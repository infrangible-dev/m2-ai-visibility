<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model\Markdown;

use Infrangible\AiVisibility\Model\Catalog;
use Infrangible\AiVisibility\Model\Text;
use Magento\Catalog\Helper\Output;
use Magento\Catalog\Model\Category;
use Magento\Framework\Exception\LocalizedException;

/**
 * The Markdown version of a category page: name, description and the products of the category with link and summary.
 */
class CategoryPage
{
    /**
     * @param Converter $converter
     * @param Text $text
     * @param Output $outputHelper
     * @param Catalog $catalog
     */
    public function __construct(
        protected Converter $converter,
        protected Text $text,
        protected Output $outputHelper,
        protected Catalog $catalog
    ) {
    }

    /**
     * Returns the category page as Markdown.
     *
     * @param Category $category
     * @param int $storeId
     *
     * @return string
     */
    public function render(Category $category, int $storeId): string
    {
        $blocks = ['# ' . $this->text->summarize($category->getName(), 0)];

        $html = $category->getData('description');

        if (is_string($html) && trim($html) !== '') {
            try {
                $processed = $this->outputHelper->categoryAttribute($category, $html, 'description');
            } catch (LocalizedException) {
                // the content without processed directives
                $processed = $html;
            }

            $description = $this->converter->convert($processed);

            if ($description !== '') {
                $blocks[] = $description;
            }
        }

        $products = $this->catalog->getProductLinks($storeId, $category);

        if (count($products) > 0) {
            $blocks[] = '## ' . __('Products') . "\n\n" . implode("\n", $products);
        }

        return implode("\n\n", $blocks) . "\n";
    }
}
