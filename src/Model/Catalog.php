<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model;

use FeWeDev\Base\Variables;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Cms\Helper\Page as PageHelper;
use Magento\Cms\Model\Page;
use Magento\Cms\Model\ResourceModel\Page\CollectionFactory as PageCollectionFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Reads the categories of the menu, the newest products and the CMS pages of a store, as link lists or with content.
 */
class Catalog
{
    /** The deepest level of categories in llms.txt: the main categories and their subcategories. */
    private const MAX_CATEGORY_LEVEL = 3;

    /**
     * @param Config $config
     * @param Text $text
     * @param Variables $variables
     * @param StoreManagerInterface $storeManager
     * @param ScopeConfigInterface $scopeConfig
     * @param CategoryCollectionFactory $categoryCollectionFactory
     * @param ProductCollectionFactory $productCollectionFactory
     * @param PageCollectionFactory $pageCollectionFactory
     * @param PageHelper $pageHelper
     * @param Visibility $visibility
     * @param ProductDescription $productDescription
     */
    public function __construct(
        protected Config $config,
        protected Text $text,
        protected Variables $variables,
        protected StoreManagerInterface $storeManager,
        protected ScopeConfigInterface $scopeConfig,
        protected CategoryCollectionFactory $categoryCollectionFactory,
        protected ProductCollectionFactory $productCollectionFactory,
        protected PageCollectionFactory $pageCollectionFactory,
        protected PageHelper $pageHelper,
        protected Visibility $visibility,
        protected ProductDescription $productDescription
    ) {
    }

    /**
     * Returns the active categories of the menu of the store in the order of the menu.
     *
     * The main categories are each followed by their subcategories.
     *
     * @param int $storeId
     *
     * @return list<Category>
     * @throws LocalizedException
     */
    public function getMenuCategories(int $storeId): array
    {
        $rootCategoryId = $this->variables->intValue($this->getStore($storeId)->getRootCategoryId());

        $collection = $this->categoryCollectionFactory->create();

        $collection->setStoreId($storeId);
        $collection->addAttributeToSelect(['name', 'description', 'meta_description', 'landing_page', 'display_mode']);
        $collection->addIsActiveFilter();
        $collection->addAttributeToFilter('include_in_menu', ['eq' => 1]);
        $collection->addFieldToFilter('path', ['like' => sprintf('%d/%d/%%', Category::TREE_ROOT_ID, $rootCategoryId)]);
        $collection->addFieldToFilter('level', ['lteq' => self::MAX_CATEGORY_LEVEL]);
        $collection->addUrlRewriteToResult();
        $collection->setOrder('position');

        $childrenByParent = [];

        /** @var Category $category */
        foreach ($collection as $category) {
            $childrenByParent[ $this->variables->intValue($category->getParentId()) ][] = $category;
        }

        return $this->sortTree($childrenByParent, $rootCategoryId);
    }

    /**
     * Returns the store with the ID.
     *
     * @param int|string|null $storeId null for the current store
     *
     * @return Store
     * @throws NoSuchEntityException if there is no such store
     */
    public function getStore(int|string|null $storeId = null): Store
    {
        $store = $this->storeManager->getStore($storeId);

        if (! $store instanceof Store) {
            throw new NoSuchEntityException(__('The store that was requested wasn\'t found.'));
        }

        return $store;
    }

    /**
     * Returns the categories below the parent, each followed by its subcategories.
     *
     * @param array $childrenByParent
     * @param int $parentId
     *
     * @phpstan-param array<int, list<Category>> $childrenByParent
     *
     * @return list<Category>
     */
    private function sortTree(array $childrenByParent, int $parentId): array
    {
        $categories = [];

        foreach ($childrenByParent[ $parentId ] ?? [] as $category) {
            $categories[] = $category;

            array_push(
                $categories,
                ...$this->sortTree($childrenByParent, $this->variables->intValue($category->getId()))
            );
        }

        return $categories;
    }

    /**
     * Returns the menu categories of the store as Markdown list, subcategories indented.
     *
     * The summary is the meta description, else the description, else the text of the list of summaries.
     *
     * @param list<Category> $categories
     * @param array $summaries summaries by category ID, for example the content of the CMS blocks
     *
     * @phpstan-param array<int, string> $summaries
     *
     * @return list<string>
     */
    public function getCategoryLinks(array $categories, array $summaries = []): array
    {
        $lines = [];

        foreach ($categories as $category) {
            $indent = str_repeat('  ', max(0, $this->variables->intValue($category->getLevel()) - 2));

            $description = $category->getData('meta_description');

            if ($this->text->summarize($description) === '') {
                $description = $category->getData('description');
            }

            if ($this->text->summarize($description) === '') {
                $description = $summaries[ $this->variables->intValue($category->getId()) ] ?? '';
            }

            $lines[] = $indent . $this->formatLink($category->getName(), $category->getUrl(), $description);
        }

        return $lines;
    }

    /**
     * Returns the newest enabled and visible products of the store or of a category.
     *
     * At most the number of products of the settings.
     *
     * @param int $storeId
     * @param Category|null $category
     * @param bool $allAttributes whether to load all attributes, for example for the content of the products
     *
     * @return list<Product>
     */
    public function getProducts(int $storeId, ?Category $category = null, bool $allAttributes = false): array
    {
        $limit = $this->config->getProductLimit($storeId);

        if ($limit === 0) {
            return [];
        }

        $collection = $this->productCollectionFactory->create();

        $collection->setStoreId($storeId);
        $collection->addStoreFilter($storeId);
        $collection->addAttributeToSelect(
            $allAttributes ? '*' : ['name', 'short_description', 'meta_description', 'description']
        );
        $collection->addAttributeToFilter('status', ['eq' => Status::STATUS_ENABLED]);
        $collection->setVisibility($this->visibility->getVisibleInSiteIds());

        if ($category !== null) {
            $collection->addCategoryFilter($category);
        }

        $collection->addUrlRewrite();
        $collection->setOrder('created_at');
        $collection->setOrder('entity_id');
        $collection->setPageSize($limit);
        $collection->setCurPage(1);

        $products = [];

        foreach ($collection as $product) {
            if ($product instanceof Product) {
                $products[] = $product;
            }
        }

        return $products;
    }

    /**
     * Returns the products of the store or of a category as Markdown list.
     *
     * @param int $storeId
     * @param Category|null $category
     *
     * @return list<string>
     */
    public function getProductLinks(int $storeId, ?Category $category = null): array
    {
        return array_map([$this, 'formatProductLink'], $this->getProducts($storeId, $category));
    }

    /**
     * Returns the entry of the product in a Markdown link list.
     *
     * The summary is its meta description, else its short description, else its description, else the description of
     * the event "infrangible_aivisibility_product_description".
     *
     * @param Product $product
     *
     * @return string
     */
    public function formatProductLink(Product $product): string
    {
        $description = $product->getData('meta_description');

        foreach (['short_description', 'description'] as $attributeCode) {
            if ($this->text->summarize($description) === '') {
                $description = $product->getData($attributeCode);
            }
        }

        if ($this->text->summarize($description) === '') {
            $description = $this->productDescription->get($product);
        }

        return $this->formatLink($product->getName(), $product->getProductUrl(), $description);
    }

    /**
     * Returns the active CMS pages of the store, without the pages for missing pages and for blocked cookies.
     *
     * @param int $storeId
     *
     * @return list<Page>
     */
    public function getPages(int $storeId): array
    {
        $technicalPages = [
            $this->getPageIdentifier('web/default/cms_no_route', $storeId),
            $this->getPageIdentifier('web/default/cms_no_cookies', $storeId)
        ];

        $collection = $this->pageCollectionFactory->create();

        $collection->addStoreFilter($storeId);
        $collection->addFieldToFilter('is_active', 1);
        $collection->setOrder('title', 'ASC');

        $pages = [];

        foreach ($collection as $page) {
            if ($page instanceof Page && ! in_array($page->getIdentifier(), $technicalPages, true)) {
                $pages[] = $page;
            }
        }

        return $pages;
    }

    /**
     * Returns the identifier of the CMS page of a setting, for example of the home page.
     *
     * @param string $path
     * @param int|string|null $storeId
     *
     * @return string the identifier without the ID that Magento adds in the settings ("home|2")
     */
    private function getPageIdentifier(string $path, int|string|null $storeId): string
    {
        $value = $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);

        return is_scalar($value) ? explode('|', trim((string)$value))[ 0 ] : '';
    }

    /**
     * Returns the URL of the CMS page in the current store, the base URL of the store for the home page.
     *
     * @param Page $page
     *
     * @return string an empty text if the page has no URL
     */
    public function getPageUrl(Page $page): string
    {
        if ($page->getIdentifier() === $this->getPageIdentifier('web/default/cms_home_page', null)) {
            try {
                return $this->getStore()->getBaseUrl();
            } catch (NoSuchEntityException) {
                return '';
            }
        }

        $pageUrl = $this->pageHelper->getPageUrl($this->variables->stringValue($page->getId()));

        return $this->variables->stringValueOrDefault($pageUrl);
    }

    /**
     * Returns the CMS pages of the store as Markdown list.
     *
     * @param list<Page> $pages
     *
     * @return list<string>
     */
    public function getPageLinks(array $pages): array
    {
        $lines = [];

        foreach ($pages as $page) {
            $url = $this->getPageUrl($page);

            if ($url !== '') {
                $lines[] = $this->formatLink($page->getTitle(), $url, $page->getMetaDescription());
            }
        }

        return $lines;
    }

    /**
     * Returns an entry of a Markdown link list: "- [name](url): summary".
     *
     * @param mixed $name
     * @param string $url
     * @param mixed $description
     *
     * @return string
     */
    public function formatLink(mixed $name, string $url, mixed $description): string
    {
        $summary = $this->text->summarize($description);

        return sprintf(
            '- [%s](%s)%s',
            str_replace(['[', ']'], ['\[', '\]'], $this->text->summarize($name, 0)),
            str_replace([' ', '(', ')'], ['%20', '%28', '%29'], $url),
            $summary !== '' ? ': ' . $summary : ''
        );
    }
}
