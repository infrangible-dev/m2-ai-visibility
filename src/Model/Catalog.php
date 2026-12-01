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
        protected Visibility $visibility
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
        $collection->addAttributeToSelect(['name', 'description', 'meta_description']);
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
     * @param list<Category> $categories
     *
     * @return list<string>
     */
    public function getCategoryLinks(array $categories): array
    {
        $lines = [];

        foreach ($categories as $category) {
            $indent = str_repeat('  ', max(0, $this->variables->intValue($category->getLevel()) - 2));

            $lines[] = $indent . $this->formatLink(
                $category->getName(),
                $category->getUrl(),
                $category->getData('meta_description') ?: $category->getData('description')
            );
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
     *
     * @return list<Product>
     */
    public function getProducts(int $storeId, ?Category $category = null): array
    {
        $limit = $this->config->getProductLimit($storeId);

        if ($limit === 0) {
            return [];
        }

        $collection = $this->productCollectionFactory->create();

        $collection->setStoreId($storeId);
        $collection->addStoreFilter($storeId);
        $collection->addAttributeToSelect(['name', 'short_description', 'meta_description', 'description']);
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
     * The summary is its meta description, else its short description, else its description.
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

        return $this->formatLink($product->getName(), $product->getProductUrl(), $description);
    }

    /**
     * Returns the active CMS pages of the store, without the page for missing pages.
     *
     * @param int $storeId
     *
     * @return list<Page>
     */
    public function getPages(int $storeId): array
    {
        $noRoute = $this->scopeConfig->getValue('web/default/cms_no_route', ScopeInterface::SCOPE_STORE, $storeId);

        $collection = $this->pageCollectionFactory->create();

        $collection->addStoreFilter($storeId);
        $collection->addFieldToFilter('is_active', 1);
        $collection->setOrder('title', 'ASC');

        $pages = [];

        foreach ($collection as $page) {
            if ($page instanceof Page && $page->getIdentifier() !== $noRoute) {
                $pages[] = $page;
            }
        }

        return $pages;
    }

    /**
     * Returns the URL of the CMS page in the current store.
     *
     * @param Page $page
     *
     * @return string an empty text if the page has no URL
     */
    public function getPageUrl(Page $page): string
    {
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
