<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Observer;

use FeWeDev\Base\Variables;
use Infrangible\AiVisibility\Model\Config;
use Infrangible\AiVisibility\Model\IndexNow\Queue;
use Infrangible\AiVisibility\Model\LlmsTxt;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Cleans llms.txt from the cache and queues the page for IndexNow when a product, category or CMS page is saved or
 * deleted.
 */
class EntityChange implements ObserverInterface
{
    /** The entity types of the URL rewrites and the data keys of the entity by event. */
    private const EVENTS = [
        'catalog_product_save_after'    => [Queue::ENTITY_PRODUCT, 'product'],
        'catalog_product_delete_after'  => [Queue::ENTITY_PRODUCT, 'product'],
        'catalog_category_save_after'   => [Queue::ENTITY_CATEGORY, 'category'],
        'catalog_category_delete_after' => [Queue::ENTITY_CATEGORY, 'category'],
        'cms_page_save_after'           => [Queue::ENTITY_CMS_PAGE, 'object'],
        'cms_page_delete_after'         => [Queue::ENTITY_CMS_PAGE, 'object']
    ];

    /**
     * @param Config $config
     * @param Queue $queue
     * @param CacheInterface $cache
     * @param StoreManagerInterface $storeManager
     * @param Variables $variables
     */
    public function __construct(
        protected Config $config,
        protected Queue $queue,
        protected CacheInterface $cache,
        protected StoreManagerInterface $storeManager,
        protected Variables $variables
    ) {
    }

    /**
     * Cleans the cache and queues the saved entity.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();
        [$entityType, $dataKey] = self::EVENTS[ $event->getName() ] ?? [null, null];

        if ($entityType === null || $dataKey === null) {
            return;
        }

        $this->cache->clean([LlmsTxt::CACHE_TAG]);

        $entity = $event->getData($dataKey);

        // deleted pages have no URL any more, IndexNow is only told about changed pages
        if (! $entity instanceof AbstractModel || str_ends_with($event->getName(), '_delete_after') ||
            ! $this->isIndexNowEnabled()) {

            return;
        }

        $this->queue->add($entityType, $this->variables->intValue($entity->getId()));
    }

    /**
     * Checks whether a store sends changed pages to IndexNow.
     *
     * @return bool
     */
    private function isIndexNowEnabled(): bool
    {
        foreach ($this->storeManager->getStores() as $store) {
            if ($this->config->isIndexNowEnabled($store->getId())) {
                return true;
            }
        }

        return false;
    }
}
