<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model;

use FeWeDev\Base\Variables;
use Infrangible\AiVisibility\Model\Markdown\CmsPage;
use Infrangible\AiVisibility\Model\Markdown\CategoryPage;
use Infrangible\AiVisibility\Model\Markdown\ProductPage;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product;
use Magento\Cms\Model\Page;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Builds llms.txt (link lists of categories, products and CMS pages, see https://llmstxt.org) and llms-full.txt (the
 * same pages with their content) of a store, kept in the cache until the catalog or the CMS pages change.
 */
class LlmsTxt
{
    /** The tag of the cached files, cleaned when products, categories or CMS pages are saved. */
    public const CACHE_TAG = 'infrangible_aivisibility_llms';

    /** The lifetime of the cached files in seconds. */
    private const CACHE_LIFETIME = 86400;

    /**
     * @param Config $config
     * @param Catalog $catalog
     * @param Text $text
     * @param CmsPage $cmsPage
     * @param Variables $variables
     * @param StoreManagerInterface $storeManager
     * @param ScopeConfigInterface $scopeConfig
     * @param CacheInterface $cache
     * @param CategoryPage $categoryPage
     * @param ProductPage $productPage
     */
    public function __construct(
        protected Config $config,
        protected Catalog $catalog,
        protected Text $text,
        protected CmsPage $cmsPage,
        protected Variables $variables,
        protected StoreManagerInterface $storeManager,
        protected ScopeConfigInterface $scopeConfig,
        protected CacheInterface $cache,
        protected CategoryPage $categoryPage,
        protected ProductPage $productPage
    ) {
    }

    /**
     * Returns llms.txt or llms-full.txt of the current store, from the cache if possible.
     *
     * @param bool $full whether to return llms-full.txt
     *
     * @return string
     * @throws LocalizedException
     */
    public function get(bool $full): string
    {
        $storeId = $this->variables->intValue($this->storeManager->getStore()->getId());
        $cacheKey = sprintf('%s_%d_%s', self::CACHE_TAG, $storeId, $full ? 'full' : 'links');

        $content = $this->cache->load($cacheKey);

        if (is_string($content) && $content !== '') {
            return $content;
        }

        $content = $this->build($storeId, $full);

        $this->cache->save($content, $cacheKey, [self::CACHE_TAG], self::CACHE_LIFETIME);

        return $content;
    }

    /**
     * Builds llms.txt or llms-full.txt of the store.
     *
     * @param int $storeId
     * @param bool $full
     *
     * @return string
     * @throws LocalizedException
     */
    public function build(int $storeId, bool $full): string
    {
        $store = $this->catalog->getStore($storeId);

        $name = $this->getStoreValue('general/store_information/name', $storeId);
        $description = $this->config->getLlmsDescription($storeId);

        if ($description === '') {
            $description = $this->getStoreValue('design/head/default_description', $storeId);
        }

        $blocks = ['# ' . ($name !== '' ? $name : $this->text->summarize($store->getFrontendName(), 0))];

        if ($description !== '') {
            $blocks[] = '> ' . $this->text->summarize($description, 0);
        }

        $introduction = __('Online shop at %1.', $store->getBaseUrl())->render();

        if ($this->config->isMarkdownEnabled($storeId)) {
            $introduction .= ' ' . __(
                'Products, categories and CMS pages are also available as Markdown: add ".md" to their URL.'
            )->render();
        }

        $blocks[] = $introduction;

        $categories = $this->catalog->getMenuCategories($storeId);
        $products = $this->catalog->getProducts($storeId, null, $full);
        $pages = $this->catalog->getPages($storeId);

        if ($full) {
            $blocks[] = $this->buildFullSection(
                __('Categories')->render(),
                $this->getCategorySections($categories, $storeId)
            );
            $blocks[] = $this->buildFullSection(__('Products')->render(), $this->getProductSections($products));
            $blocks[] = $this->buildFullSection(__('Pages')->render(), $this->getPageSections($pages));
        } else {
            $blocks[] = $this->buildLinkSection(
                __('Categories')->render(),
                $this->catalog->getCategoryLinks($categories, $this->getCategorySummaries($categories, $storeId))
            );
            $blocks[] = $this->buildLinkSection(
                __('Products')->render(),
                array_map([$this->catalog, 'formatProductLink'], $products)
            );
            $blocks[] = $this->buildLinkSection(__('Pages')->render(), $this->catalog->getPageLinks($pages));
        }

        return implode("\n\n", array_filter($blocks)) . "\n";
    }

    /**
     * Returns a section with a link list, or an empty text without links.
     *
     * @param string $title
     * @param list<string> $links
     *
     * @return string
     */
    private function buildLinkSection(string $title, array $links): string
    {
        return count($links) > 0 ? '## ' . $title . "\n\n" . implode("\n", $links) : '';
    }

    /**
     * Returns a section with subsections, or an empty text without subsections.
     *
     * @param string $title
     * @param list<string> $subsections
     *
     * @return string
     */
    private function buildFullSection(string $title, array $subsections): string
    {
        return count($subsections) > 0 ? '## ' . $title . "\n\n" . implode("\n\n", $subsections) : '';
    }

    /**
     * Returns a subsection with heading, URL and content.
     *
     * @param mixed $name
     * @param string $url
     * @param string $content Markdown
     *
     * @return string
     */
    private function buildSubsection(mixed $name, string $url, string $content): string
    {
        // headings of the content are moved below the level of the subsection
        $content = preg_replace('/^(#{1,4}) /m', '###$1 ', $content) ?? $content;

        return '### ' . $this->text->summarize($name, 0) . "\n\n" . $url . ($content !== '' ? "\n\n" . $content : '');
    }

    /**
     * Returns the CMS blocks of the categories as summaries for the link list.
     *
     * Used for categories without meta description and description.
     *
     * @param list<Category> $categories
     * @param int $storeId
     *
     * @return array<int, string> the HTML of the blocks by category ID
     */
    private function getCategorySummaries(array $categories, int $storeId): array
    {
        $summaries = [];

        foreach ($categories as $category) {
            $summaries[ $this->variables->intValue($category->getId()) ] =
                $this->categoryPage->getLandingPageHtml($category, $storeId);
        }

        return $summaries;
    }

    /**
     * Returns the subsections of the categories with their descriptions and CMS blocks.
     *
     * @param list<Category> $categories
     * @param int $storeId
     *
     * @return list<string>
     */
    private function getCategorySections(array $categories, int $storeId): array
    {
        $sections = [];

        foreach ($categories as $category) {
            $sections[] = $this->buildSubsection(
                $category->getName(),
                $category->getUrl(),
                $this->categoryPage->renderContent($category, $storeId)
            );
        }

        return $sections;
    }

    /**
     * Returns the subsections of the products with their facts, attributes, image and description.
     *
     * @param list<Product> $products
     *
     * @return list<string>
     */
    private function getProductSections(array $products): array
    {
        $sections = [];

        foreach ($products as $product) {
            $sections[] = $this->buildSubsection(
                $product->getName(),
                $product->getProductUrl(),
                $this->productPage->renderContent($product)
            );
        }

        return $sections;
    }

    /**
     * Returns the subsections of the CMS pages with their content.
     *
     * @param list<Page> $pages
     *
     * @return list<string>
     */
    private function getPageSections(array $pages): array
    {
        $sections = [];

        foreach ($pages as $page) {
            $url = $this->catalog->getPageUrl($page);

            if ($url !== '') {
                $sections[] = $this->buildSubsection($page->getTitle(), $url, $this->cmsPage->renderContent($page));
            }
        }

        return $sections;
    }

    /**
     * Returns a setting of the store as trimmed text.
     *
     * @param string $path
     * @param int $storeId
     *
     * @return string
     */
    private function getStoreValue(string $path, int $storeId): string
    {
        $value = $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);

        return is_scalar($value) ? trim((string)$value) : '';
    }
}
