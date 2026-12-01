<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model;

use FeWeDev\Base\Variables;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;

/**
 * Finds the product, category or CMS page of a URL path from the URL rewrites of the current store.
 */
class MarkdownUrl
{
    /** The suffix of the URLs of the Markdown versions. */
    public const SUFFIX = '.md';

    /** The entity types of URL rewrites that have a Markdown version. */
    public const ENTITY_TYPES = ['product', 'category', 'cms-page'];

    /**
     * @param UrlFinderInterface $urlFinder
     * @param StoreManagerInterface $storeManager
     * @param Variables $variables
     */
    public function __construct(
        protected UrlFinderInterface $urlFinder,
        protected StoreManagerInterface $storeManager,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the entity type and ID of the page with the URL path.
     *
     * @param string $path the path without leading slash, for example "joust-duffle-bag.html"
     *
     * @return array{type: string, id: int}|null null if no product, category or CMS page has this path
     */
    public function findPage(string $path): ?array
    {
        if ($path === '') {
            return null;
        }

        try {
            $storeId = $this->variables->intValue($this->storeManager->getStore()->getId());
        } catch (NoSuchEntityException) {
            return null;
        }

        $urlRewrite = $this->urlFinder->findOneByData(
            [UrlRewrite::REQUEST_PATH => $path, UrlRewrite::STORE_ID => $storeId]
        );

        if ($urlRewrite === null || $urlRewrite->getRedirectType() !== 0 ||
            ! in_array($urlRewrite->getEntityType(), self::ENTITY_TYPES, true)) {

            return null;
        }

        return ['type' => $urlRewrite->getEntityType(), 'id' => $this->variables->intValue($urlRewrite->getEntityId())];
    }
}
