<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Test\Unit\Observer;

use FeWeDev\Base\Variables;
use Infrangible\AiVisibility\Model\IndexNow\Queue;
use Infrangible\AiVisibility\Model\LlmsTxt;
use Infrangible\AiVisibility\Observer\EntityChange;
use Infrangible\AiVisibility\Test\Unit\ConfigTestCase;
use Magento\Catalog\Model\Product;
use Magento\Cms\Model\Page;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Tests the reactions to changed products, categories and CMS pages.
 */
class EntityChangeTest extends ConfigTestCase
{
    /**
     * Runs the observer for the event with the settings and returns the queued entities and the cleaned cache tags.
     *
     * @param array<string, string> $values
     * @param string $eventName
     * @param array<string, mixed> $eventData
     *
     * @return array{list<string>, list<string>}
     */
    private function observe(array $values, string $eventName, array $eventData): array
    {
        $queued = [];
        $cleanedTags = [];

        $queue = $this->createStub(Queue::class);
        $queue->method('add')->willReturnCallback(
            function (string $entityType, int $entityId) use (&$queued): void {
                $queued[] = $entityType . ' ' . $entityId;
            }
        );

        $cache = $this->createStub(CacheInterface::class);
        $cache->method('clean')->willReturnCallback(
            function (array $tags = []) use (&$cleanedTags): bool {
                array_push($cleanedTags, ...$tags);

                return true;
            }
        );

        $store = $this->createStub(Store::class);
        $store->method('getId')->willReturn('1');

        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStores')->willReturn([1 => $store]);

        $observer = new EntityChange($this->createConfig($values), $queue, $cache, $storeManager, new Variables());

        $event = new Event($eventData);
        $event->setName($eventName);

        $observer->execute(new Observer(['event' => $event]));

        return [$queued, $cleanedTags];
    }

    /**
     * Saved pages clean llms.txt and are queued for IndexNow if a store has IndexNow.
     */
    public function testQueuesSavedPages(): void
    {
        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn('5');

        $page = $this->createStub(Page::class);
        $page->method('getId')->willReturn('2');

        $indexNow = ['indexnow/enable' => '1', 'indexnow/key' => 'abcdef12'];

        $this->assertSame(
            [['product 5'], [LlmsTxt::CACHE_TAG]],
            $this->observe($indexNow, 'catalog_product_save_after', ['product' => $product])
        );
        $this->assertSame(
            [['cms-page 2'], [LlmsTxt::CACHE_TAG]],
            $this->observe($indexNow, 'cms_page_save_after', ['object' => $page])
        );
        $this->assertSame(
            [[], [LlmsTxt::CACHE_TAG]],
            $this->observe($indexNow, 'catalog_product_delete_after', ['product' => $product])
        );
        $this->assertSame(
            [[], [LlmsTxt::CACHE_TAG]],
            $this->observe([], 'catalog_product_save_after', ['product' => $product])
        );
        $this->assertSame([[], []], $this->observe($indexNow, 'other_event', ['product' => $product]));
    }
}
