<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Test\Unit\Plugin;

use Infrangible\AiVisibility\Model\Config;
use Infrangible\AiVisibility\Model\MarkdownUrl;
use Infrangible\AiVisibility\Plugin\Framework\App\MarkdownLink;
use Infrangible\AiVisibility\Test\Unit\ConfigTestCase;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Page\Config as PageConfig;
use Magento\Framework\View\Result\Page;

/**
 * Tests the links of pages to their Markdown versions.
 */
class MarkdownLinkTest extends ConfigTestCase
{
    /**
     * Creates the plugin for a request of the path; "bag.html" has a Markdown version.
     *
     * @param Config $config
     * @param string $path
     *
     * @return MarkdownLink
     */
    private function createPlugin(Config $config, string $path): MarkdownLink
    {
        $markdownUrl = $this->createStub(MarkdownUrl::class);
        $markdownUrl->method('findPage')->willReturnCallback(
            fn(string $path): ?array => $path === 'bag.html' ? ['type' => 'product', 'id' => 5] : null
        );

        $request = $this->createStub(Http::class);
        $request->method('getOriginalPathInfo')->willReturn($path);

        $urlBuilder = $this->createStub(UrlInterface::class);
        $urlBuilder->method('getDirectUrl')->willReturnCallback(fn(string $url): string => 'https://shop.test/' . $url);

        return new MarkdownLink($config, $markdownUrl, $request, $urlBuilder);
    }

    /**
     * Creates a page result whose config expects the link.
     *
     * @param string|null $url the URL of the link, null if no link is expected
     *
     * @return Page
     */
    private function createPage(?string $url): Page
    {
        $pageConfig = $this->createMock(PageConfig::class);

        if ($url === null) {
            $pageConfig->expects($this->never())->method('addRemotePageAsset');
        } else {
            $pageConfig->expects($this->once())->method('addRemotePageAsset')->with(
                $url,
                'markdown',
                ['attributes' => ['rel' => 'alternate', 'type' => 'text/markdown']]
            );
        }

        $page = $this->createStub(Page::class);
        $page->method('getConfig')->willReturn($pageConfig);

        return $page;
    }

    /**
     * Pages with a Markdown version get the link if Markdown pages are enabled.
     */
    public function testLinksTheMarkdownVersion(): void
    {
        $enabled = $this->createConfig(['markdown/enable' => '1']);
        $action = $this->createStub(ActionInterface::class);

        $page = $this->createPage('https://shop.test/bag.html.md');
        $this->assertSame($page, $this->createPlugin($enabled, '/bag.html')->afterExecute($action, $page));

        $this->createPlugin($enabled, '/catalog/product/view/id/5')->afterExecute($action, $this->createPage(null));
        $this->createPlugin($this->createConfig([]), '/bag.html')->afterExecute($action, $this->createPage(null));

        $raw = $this->createStub(Raw::class);
        $this->assertSame($raw, $this->createPlugin($enabled, '/bag.html')->afterExecute($action, $raw));
    }
}
