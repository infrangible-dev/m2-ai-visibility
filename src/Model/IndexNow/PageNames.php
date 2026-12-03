<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model\IndexNow;

use FeWeDev\Base\Variables;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Cms\Model\ResourceModel\Page\CollectionFactory as PageCollectionFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\Store;

/**
 * The names of the products and categories and the titles of the CMS pages in the IndexNow queue.
 */
class PageNames
{
    /**
     * @param ProductCollectionFactory $productCollectionFactory
     * @param CategoryCollectionFactory $categoryCollectionFactory
     * @param PageCollectionFactory $pageCollectionFactory
     * @param Variables $variables
     */
    public function __construct(
        protected ProductCollectionFactory $productCollectionFactory,
        protected CategoryCollectionFactory $categoryCollectionFactory,
        protected PageCollectionFactory $pageCollectionFactory,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the names of the admin store view by entity type and ID; deleted entities have no name.
     *
     * @param array $entityIds the IDs by entity type
     *
     * @phpstan-param array<string, list<int>> $entityIds
     *
     * @return array<string, array<int, string>>
     * @throws LocalizedException
     */
    public function getNames(array $entityIds): array
    {
        $names = [];

        foreach ($entityIds as $entityType => $ids) {
            $ids = array_values(array_unique($ids));

            if (count($ids) === 0) {
                continue;
            }

            $items = match ($entityType) {
                Queue::ENTITY_PRODUCT => $this->productCollectionFactory->create()->setStoreId(
                    Store::DEFAULT_STORE_ID
                )->addAttributeToSelect('name')->addIdFilter($ids)->getItems(),
                Queue::ENTITY_CATEGORY => $this->categoryCollectionFactory->create()->setStoreId(
                    Store::DEFAULT_STORE_ID
                )->addAttributeToSelect('name')->addIdFilter($ids)->getItems(),
                Queue::ENTITY_CMS_PAGE => $this->pageCollectionFactory->create()->addFieldToFilter(
                    'page_id',
                    ['in' => $ids]
                )->getItems(),
                default => []
            };

            [$idField, $nameField] =
                $entityType === Queue::ENTITY_CMS_PAGE ? ['page_id', 'title'] : ['entity_id', 'name'];

            foreach ($items as $item) {
                $names[ $entityType ][ $this->variables->intValue($item->getData($idField)) ] =
                    $this->variables->stringValueOrDefault($item->getData($nameField));
            }
        }

        return $names;
    }
}
