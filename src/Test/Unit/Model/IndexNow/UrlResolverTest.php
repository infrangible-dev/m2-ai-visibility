<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Test\Unit\Model\IndexNow;

use FeWeDev\Base\Variables;
use Infrangible\AiVisibility\Model\IndexNow\UrlResolver;
use Infrangible\AiVisibility\Model\MarkdownUrl;
use Infrangible\AiVisibility\Test\Unit\ConfigTestCase;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;

/**
 * Tests the URLs of changed pages and of Markdown pages from the URL rewrites.
 */
class UrlResolverTest extends ConfigTestCase
{
    /**
     * Creates a URL rewrite.
     *
     * @param int $storeId
     * @param string $requestPath
     * @param string $entityType
     * @param int $redirectType
     * @param string|null $metadata
     *
     * @return UrlRewrite
     */
    private function createUrlRewrite(
        int $storeId,
        string $requestPath,
        string $entityType = 'product',
        int $redirectType = 0,
        ?string $metadata = null
    ): UrlRewrite {
        return new UrlRewrite(
            [
                UrlRewrite::STORE_ID      => (string)$storeId,
                UrlRewrite::REQUEST_PATH  => $requestPath,
                UrlRewrite::ENTITY_TYPE   => $entityType,
                UrlRewrite::ENTITY_ID     => '5',
                UrlRewrite::REDIRECT_TYPE => (string)$redirectType,
                UrlRewrite::METADATA      => $metadata
            ],
            new Json()
        );
    }

    /**
     * Creates the store manager with active stores 1 and 2 and the inactive store 3; store 1 is the current store.
     *
     * @return StoreManagerInterface
     */
    private function createStoreManager(): StoreManagerInterface
    {
        $stores = [];

        foreach ([1 => 'https://shop.test/', 2 => 'https://shop.test/de/', 3 => 'https://old.test/'] as $id => $url) {
            $store = $this->createStub(Store::class);
            $store->method('getId')->willReturn((string)$id);
            $store->method('getBaseUrl')->willReturn($url);
            $store->method('getIsActive')->willReturn($id !== 3);
            $stores[ $id ] = $store;
        }

        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturnCallback(
            fn(int|string|null $storeId = null): Store => $stores[ (int)($storeId ?? 1) ]
        );

        return $storeManager;
    }

    /**
     * Each store with IndexNow gets the URL without category path.
     */
    public function testReturnsTheUrlsOfTheStoresWithIndexNow(): void
    {
        $urlFinder = $this->createStub(UrlFinderInterface::class);
        $urlFinder->method('findAllByData')->willReturn(
            [
                $this->createUrlRewrite(1, 'gear/bags/bag.html', 'product', 0, '{"category_id":"3"}'),
                $this->createUrlRewrite(1, 'bag.html'),
                $this->createUrlRewrite(2, 'bag-de.html'),
                $this->createUrlRewrite(3, 'bag.html'),
                $this->createUrlRewrite(4, 'bag.html')
            ]
        );

        $resolver = new UrlResolver(
            $this->createConfig(
                ['indexnow/enable' => '1', 'indexnow/key' => 'abcdef12'],
                [4 => ['indexnow/enable' => '0']]
            ),
            $this->createStoreManager(),
            $urlFinder,
            new Variables()
        );

        $this->assertSame(
            [1 => 'https://shop.test/bag.html', 2 => 'https://shop.test/de/bag-de.html'],
            $resolver->getUrls('product', 5)
        );
    }

    /**
     * Markdown pages are found by the path of the page in the current store, not for redirects or other entities.
     */
    public function testFindsThePageOfAPath(): void
    {
        $urlRewrites = [
            'bag.html'      => $this->createUrlRewrite(1, 'bag.html'),
            'about-us'      => $this->createUrlRewrite(1, 'about-us', 'cms-page'),
            'old-bag.html'  => $this->createUrlRewrite(1, 'old-bag.html', 'product', 301),
            'custom.html'   => $this->createUrlRewrite(1, 'custom.html', 'custom')
        ];

        $urlFinder = $this->createStub(UrlFinderInterface::class);
        $urlFinder->method('findOneByData')->willReturnCallback(
            fn(array $data): ?UrlRewrite => $data[ UrlRewrite::STORE_ID ] === 1 ?
                ($urlRewrites[ $data[ UrlRewrite::REQUEST_PATH ] ] ?? null) : null
        );

        $markdownUrl = new MarkdownUrl($urlFinder, $this->createStoreManager(), new Variables());

        $this->assertSame(['type' => 'product', 'id' => 5], $markdownUrl->findPage('bag.html'));
        $this->assertSame(['type' => 'cms-page', 'id' => 5], $markdownUrl->findPage('about-us'));
        $this->assertNull($markdownUrl->findPage('old-bag.html'));
        $this->assertNull($markdownUrl->findPage('custom.html'));
        $this->assertNull($markdownUrl->findPage('missing.html'));
        $this->assertNull($markdownUrl->findPage(''));
    }
}
