<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Test\Unit\Model\IndexNow;

use FeWeDev\Base\Variables;
use Infrangible\AiVisibility\Model\IndexNow\PageNames;
use Infrangible\AiVisibility\Model\IndexNow\Queue;
use Magento\Catalog\Model\ResourceModel\Category\Collection as CategoryCollection;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Catalog\Model\ResourceModel\Product\Collection as ProductCollection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Cms\Model\ResourceModel\Page\Collection as PageCollection;
use Magento\Cms\Model\ResourceModel\Page\CollectionFactory as PageCollectionFactory;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

/**
 * Tests the names of the pages in the IndexNow queue.
 */
class PageNamesTest extends TestCase
{
    /**
     * Products and categories have their name, CMS pages their title; deleted entities have no name.
     *
     * @throws LocalizedException
     */
    public function testReturnsTheNamesByEntityType(): void
    {
        $productCollection = $this->createMock(ProductCollection::class);
        $productCollection->method('setStoreId')->willReturnSelf();
        $productCollection->method('addAttributeToSelect')->willReturnSelf();
        $productCollection->expects($this->once())->method('addIdFilter')->with([5, 7])->willReturnSelf();
        $productCollection->method('getItems')->willReturn(
            [new DataObject(['entity_id' => '5', 'name' => 'Joust Duffle Bag'])]
        );

        $productCollectionFactory = $this->createStub(ProductCollectionFactory::class);
        $productCollectionFactory->method('create')->willReturn($productCollection);

        $categoryCollection = $this->createStub(CategoryCollection::class);
        $categoryCollection->method('setStoreId')->willReturnSelf();
        $categoryCollection->method('addAttributeToSelect')->willReturnSelf();
        $categoryCollection->method('addIdFilter')->willReturnSelf();
        $categoryCollection->method('getItems')->willReturn([new DataObject(['entity_id' => '3', 'name' => 'Bags'])]);

        $categoryCollectionFactory = $this->createStub(CategoryCollectionFactory::class);
        $categoryCollectionFactory->method('create')->willReturn($categoryCollection);

        $pageCollection = $this->createStub(PageCollection::class);
        $pageCollection->method('addFieldToFilter')->willReturnSelf();
        $pageCollection->method('getItems')->willReturn([new DataObject(['page_id' => '2', 'title' => 'About us'])]);

        $pageCollectionFactory = $this->createStub(PageCollectionFactory::class);
        $pageCollectionFactory->method('create')->willReturn($pageCollection);

        $pageNames = new PageNames(
            $productCollectionFactory,
            $categoryCollectionFactory,
            $pageCollectionFactory,
            new Variables()
        );

        $this->assertSame(
            [
                Queue::ENTITY_PRODUCT  => [5 => 'Joust Duffle Bag'],
                Queue::ENTITY_CATEGORY => [3 => 'Bags'],
                Queue::ENTITY_CMS_PAGE => [2 => 'About us']
            ],
            $pageNames->getNames(
                [
                    Queue::ENTITY_PRODUCT  => [5, 7, 5],
                    Queue::ENTITY_CATEGORY => [3],
                    Queue::ENTITY_CMS_PAGE => [2],
                    'unknown'              => [1]
                ]
            )
        );
    }
}
