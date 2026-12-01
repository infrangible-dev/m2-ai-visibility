<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model\Markdown;

use Exception;
use Infrangible\AiVisibility\Model\Catalog;
use Infrangible\AiVisibility\Model\Text;
use Magento\Catalog\Helper\Output;
use Magento\Catalog\Model\Category;
use Magento\Cms\Api\BlockRepositoryInterface;
use Magento\Cms\Model\Template\FilterProvider;
use Magento\Framework\Exception\LocalizedException;

/**
 * The Markdown version of a category page: name, description, the CMS block of the category and the products of the
 * category with link and summary.
 */
class CategoryPage
{
    /**
     * @param Converter $converter
     * @param Text $text
     * @param Output $outputHelper
     * @param Catalog $catalog
     * @param BlockRepositoryInterface $blockRepository
     * @param FilterProvider $filterProvider
     */
    public function __construct(
        protected Converter $converter,
        protected Text $text,
        protected Output $outputHelper,
        protected Catalog $catalog,
        protected BlockRepositoryInterface $blockRepository,
        protected FilterProvider $filterProvider
    ) {
    }

    /**
     * Returns the category page as Markdown.
     *
     * Categories that only show their CMS block (display mode "Static block only") have no product list.
     *
     * @param Category $category
     * @param int $storeId
     *
     * @return string
     */
    public function render(Category $category, int $storeId): string
    {
        $blocks = ['# ' . $this->text->summarize($category->getName(), 0)];

        $content = $this->renderContent($category, $storeId);

        if ($content !== '') {
            $blocks[] = $content;
        }

        if ($category->getData('display_mode') !== Category::DM_PAGE) {
            $products = $this->catalog->getProductLinks($storeId, $category);

            if (count($products) > 0) {
                $blocks[] = '## ' . __('Products') . "\n\n" . implode("\n", $products);
            }
        }

        return implode("\n\n", $blocks) . "\n";
    }

    /**
     * Returns the content of the category as Markdown, without heading and products.
     *
     * The description and the CMS block of display modes with block.
     *
     * @param Category $category
     * @param int $storeId
     *
     * @return string
     */
    public function renderContent(Category $category, int $storeId): string
    {
        $blocks = [];

        $html = $category->getData('description');

        if (is_string($html) && trim($html) !== '') {
            try {
                $processed = $this->outputHelper->categoryAttribute($category, $html, 'description');
            } catch (LocalizedException) {
                // the content without processed directives
                $processed = $html;
            }

            $blocks[] = $this->converter->convert($processed);
        }

        $landingPage = $this->getLandingPageHtml($category, $storeId);

        if ($landingPage !== '') {
            $blocks[] = $this->converter->convert($landingPage);
        }

        return implode("\n\n", array_filter($blocks));
    }

    /**
     * Returns the CMS block of the category as HTML, with widgets and directives processed.
     *
     * @param Category $category
     * @param int $storeId
     *
     * @return string an empty text if the display mode shows no block or the block is missing or inactive
     */
    public function getLandingPageHtml(Category $category, int $storeId): string
    {
        $blockId = $category->getData('landing_page');
        $blockId = is_numeric($blockId) ? (int)$blockId : 0;

        if ($blockId === 0 || ! in_array(
            $category->getData('display_mode'),
            [Category::DM_PAGE, Category::DM_MIXED],
            true
        )) {
            return '';
        }

        try {
            $block = $this->blockRepository->getById((string)$blockId);
        } catch (LocalizedException) {
            return '';
        }

        $html = $block->getContent();

        if (! $block->isActive() || ! is_string($html) || trim($html) === '') {
            return '';
        }

        try {
            $filter = $this->filterProvider->getBlockFilter();

            // the filter of Magento_Cms renders the directives of the store
            if (method_exists($filter, 'setStoreId')) {
                $filter->setStoreId($storeId);
            }

            return $filter->filter($html);
        } catch (Exception) {
            // the content without processed directives
            return $html;
        }
    }
}
