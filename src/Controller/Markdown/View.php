<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Controller\Markdown;

use FeWeDev\Base\Variables;
use Infrangible\AiVisibility\Model\Catalog;
use Infrangible\AiVisibility\Model\Config;
use Infrangible\AiVisibility\Model\Markdown\CategoryPage;
use Infrangible\AiVisibility\Model\Markdown\CmsPage;
use Infrangible\AiVisibility\Model\Markdown\ProductPage;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Cms\Model\Page;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NotFoundException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Shows the Markdown version of a product, category or CMS page of the current store (parameters "type" and "id").
 */
class View implements HttpGetActionInterface
{
    /**
     * @param RequestInterface $request
     * @param RawFactory $rawFactory
     * @param Config $config
     * @param StoreManagerInterface $storeManager
     * @param ProductRepositoryInterface $productRepository
     * @param CategoryRepositoryInterface $categoryRepository
     * @param PageRepositoryInterface $pageRepository
     * @param Visibility $visibility
     * @param ProductPage $productPage
     * @param CategoryPage $categoryPage
     * @param CmsPage $cmsPage
     * @param Variables $variables
     * @param Catalog $catalog
     */
    public function __construct(
        protected RequestInterface $request,
        protected RawFactory $rawFactory,
        protected Config $config,
        protected StoreManagerInterface $storeManager,
        protected ProductRepositoryInterface $productRepository,
        protected CategoryRepositoryInterface $categoryRepository,
        protected PageRepositoryInterface $pageRepository,
        protected Visibility $visibility,
        protected ProductPage $productPage,
        protected CategoryPage $categoryPage,
        protected CmsPage $cmsPage,
        protected Variables $variables,
        protected Catalog $catalog
    ) {
    }

    /**
     * Returns the page as Markdown, with a canonical link to the HTML page.
     *
     * @return Raw
     * @throws NotFoundException if the page does not exist or is not shown in the store
     */
    public function execute(): Raw
    {
        if (! $this->config->isMarkdownEnabled()) {
            throw new NotFoundException(__('Page not found.'));
        }

        $type = $this->request->getParam('type');
        $id = $this->request->getParam('id');

        if (! is_string($id) || preg_match('/^\d+$/', $id) !== 1) {
            throw new NotFoundException(__('Page not found.'));
        }

        try {
            $storeId = $this->variables->intValue($this->storeManager->getStore()->getId());

            [$markdown, $url] = match ($type) {
                'product' => $this->renderProduct((int)$id, $storeId),
                'category' => $this->renderCategory((int)$id, $storeId),
                'cms-page' => $this->renderPage((int)$id, $storeId),
                default => [null, null]
            };
        } catch (LocalizedException) {
            $markdown = null;
            $url = null;
        }

        if ($markdown === null || $url === null) {
            throw new NotFoundException(__('Page not found.'));
        }

        $result = $this->rawFactory->create();

        $result->setHeader('Content-Type', 'text/markdown; charset=UTF-8', true);
        // search engines index the HTML page instead
        $result->setHeader('Link', sprintf('<%s>; rel="canonical"', $url), true);
        $result->setContents($markdown);

        return $result;
    }

    /**
     * Renders an enabled product that is visible in the catalog or search of the store.
     *
     * @param int $productId
     * @param int $storeId
     *
     * @return array{string|null, string|null} the Markdown and the URL of the HTML page
     * @throws LocalizedException
     */
    private function renderProduct(int $productId, int $storeId): array
    {
        $product = $this->productRepository->getById($productId, false, $storeId);

        if (! $product instanceof Product ||
            $this->variables->intValue($product->getStatus()) !== Status::STATUS_ENABLED ||
            ! in_array(
                $this->variables->intValue($product->getVisibility()),
                $this->visibility->getVisibleInSiteIds(),
                true
            ) ||
            ! in_array(
                $this->variables->intValue($this->storeManager->getStore($storeId)->getWebsiteId()),
                array_map([$this->variables, 'intValue'], $product->getWebsiteIds()),
                true
            )) {

            return [null, null];
        }

        return [
            $this->productPage->render($product),
            $product->getUrlModel()->getUrl($product, ['_ignore_category' => true])
        ];
    }

    /**
     * Renders an active category of the store.
     *
     * @param int $categoryId
     * @param int $storeId
     *
     * @return array{string|null, string|null} the Markdown and the URL of the HTML page
     * @throws LocalizedException
     */
    private function renderCategory(int $categoryId, int $storeId): array
    {
        $category = $this->categoryRepository->get($categoryId, $storeId);
        $rootCategoryId = $this->variables->intValue($this->catalog->getStore($storeId)->getRootCategoryId());

        if (! $category instanceof Category || ! $category->getIsActive() ||
            ! in_array($rootCategoryId, array_map([$this->variables, 'intValue'], $category->getPathIds()), true)) {

            return [null, null];
        }

        return [$this->categoryPage->render($category, $storeId), $category->getUrl()];
    }

    /**
     * Renders an active CMS page of the store.
     *
     * @param int $pageId
     * @param int $storeId
     *
     * @return array{string|null, string|null} the Markdown and the URL of the HTML page
     * @throws LocalizedException
     */
    private function renderPage(int $pageId, int $storeId): array
    {
        $page = $this->pageRepository->getById($pageId);

        if (! $page instanceof Page) {
            return [null, null];
        }

        $storeIds = array_map([$this->variables, 'intValue'], (array)$page->getData('store_id'));

        if (! $page->isActive() || ! (in_array(0, $storeIds, true) || in_array($storeId, $storeIds, true))) {
            return [null, null];
        }

        return [
            $this->cmsPage->render($page),
            $this->catalog->getStore($storeId)->getBaseUrl() . $page->getIdentifier()
        ];
    }
}
