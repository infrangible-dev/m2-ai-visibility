<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model\IndexNow;

use FeWeDev\Base\Variables;
use Infrangible\AiVisibility\Model\Config;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;

/**
 * Finds the URLs of a product, category or CMS page in the stores with IndexNow, from its URL rewrites.
 *
 * Only the URLs without category path and without redirect are used, one per store.
 */
class UrlResolver
{
    /**
     * @param Config $config
     * @param StoreManagerInterface $storeManager
     * @param UrlFinderInterface $urlFinder
     * @param Variables $variables
     */
    public function __construct(
        protected Config $config,
        protected StoreManagerInterface $storeManager,
        protected UrlFinderInterface $urlFinder,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the URLs of the entity by store ID.
     *
     * @param string $entityType the entity type of the URL rewrites: product, category or cms-page
     * @param int $entityId
     *
     * @return array<int, string>
     */
    public function getUrls(string $entityType, int $entityId): array
    {
        $urls = [];

        $urlRewrites = $this->urlFinder->findAllByData(
            [
                UrlRewrite::ENTITY_TYPE   => $entityType,
                UrlRewrite::ENTITY_ID     => $entityId,
                UrlRewrite::REDIRECT_TYPE => 0
            ]
        );

        foreach ($urlRewrites as $urlRewrite) {
            $storeId = $this->variables->intValue($urlRewrite->getStoreId());

            // product URLs with category path have the category in the metadata
            if (array_key_exists($storeId, $urls) || ! empty($urlRewrite->getMetadata()) ||
                ! $this->config->isIndexNowEnabled($storeId)) {

                continue;
            }

            try {
                $store = $this->storeManager->getStore($storeId);
            } catch (NoSuchEntityException) {
                continue;
            }

            if (! $store instanceof Store || ! $store->getIsActive()) {
                continue;
            }

            $urls[ $storeId ] = $store->getBaseUrl() . ltrim($urlRewrite->getRequestPath(), '/');
        }

        return $urls;
    }
}
