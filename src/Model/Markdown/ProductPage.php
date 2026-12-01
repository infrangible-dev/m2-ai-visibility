<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model\Markdown;

use FeWeDev\Base\Variables;
use Infrangible\AiVisibility\Model\Config;
use Infrangible\AiVisibility\Model\ProductDescription;
use Infrangible\AiVisibility\Model\Text;
use Magento\Catalog\Helper\Output;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Media\Config as MediaConfig;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use Magento\Catalog\Pricing\Price\FinalPrice;
use Magento\Catalog\Pricing\Price\FinalPriceInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;
use Magento\Framework\Pricing\PriceCurrencyInterface;

/**
 * The Markdown version of a product page: name, facts, attributes shown on the product page and the additional
 * attributes of the settings, image and description.
 */
class ProductPage
{
    /**
     * @param Converter $converter
     * @param Text $text
     * @param Output $outputHelper
     * @param MediaConfig $mediaConfig
     * @param PriceCurrencyInterface $priceCurrency
     * @param Variables $variables
     * @param Config $config
     * @param ProductDescription $productDescription
     */
    public function __construct(
        protected Converter $converter,
        protected Text $text,
        protected Output $outputHelper,
        protected MediaConfig $mediaConfig,
        protected PriceCurrencyInterface $priceCurrency,
        protected Variables $variables,
        protected Config $config,
        protected ProductDescription $productDescription
    ) {
    }

    /**
     * Returns the product page as Markdown.
     *
     * @param Product $product a product loaded with all attributes in the store
     *
     * @return string
     */
    public function render(Product $product): string
    {
        return '# ' . $this->text->summarize($product->getName(), 0) . "\n\n" . $this->renderContent($product) . "\n";
    }

    /**
     * Returns the content of the product page as Markdown, without heading: facts, attributes, image and description.
     *
     * Products without short description and description get the description of the event
     * "infrangible_aivisibility_product_description".
     *
     * @param Product $product a product loaded with all attributes in the store
     *
     * @return string
     */
    public function renderContent(Product $product): string
    {
        $name = $this->text->summarize($product->getName(), 0);
        $blocks = [];

        $facts = [
            '- ' . __('SKU') . ': ' . $this->variables->stringValueOrDefault($product->getSku()),
            '- ' . $this->getPriceLine($product),
            '- ' . __('Availability') . ': ' . ($product->isSalable() ? __('In stock') : __('Out of stock'))
        ];

        foreach ($this->getAttributeValues($product) as $label => $value) {
            $facts[] = '- ' . $label . ': ' . $value;
        }

        $blocks[] = implode("\n", $facts);

        $image = $product->getData('image');

        if (is_string($image) && $image !== '' && $image !== 'no_selection') {
            $blocks[] = sprintf('![%s](%s)', $name, $this->mediaConfig->getMediaUrl($image));
        }

        $shortDescription = $this->convertAttribute($product, 'short_description');

        if ($shortDescription !== '') {
            $blocks[] = $shortDescription;
        }

        $description = $this->convertAttribute($product, 'description');

        if ($description !== '') {
            $blocks[] = '## ' . __('Description') . "\n\n" . $description;
        }

        if ($shortDescription === '' && $description === '') {
            $generatedDescription = $this->productDescription->get($product);

            if ($generatedDescription !== '') {
                $blocks[] = $generatedDescription;
            }
        }

        return implode("\n\n", $blocks);
    }

    /**
     * Returns the line with the final price; composite products start at their lowest price.
     *
     * @param Product $product
     *
     * @return string
     */
    private function getPriceLine(Product $product): string
    {
        $finalPrice = $product->getPriceInfo()->getPrice(FinalPrice::PRICE_CODE);

        if ($product->isComposite() && $finalPrice instanceof FinalPriceInterface) {
            return __('Price') . ': ' . __('from %1', $this->formatPrice($finalPrice->getMinimalPrice()->getValue()));
        }

        return __('Price') . ': ' . $this->formatPrice($finalPrice->getAmount()->getValue());
    }

    /**
     * Formats the price in the currency of the store.
     *
     * @param float $price
     *
     * @return string
     */
    private function formatPrice(float $price): string
    {
        return $this->summarize($this->priceCurrency->format($price, false));
    }

    /**
     * Returns the values of the attributes of the product.
     *
     * The attributes that the product page shows ("Visible on Catalog Pages on Storefront") and the additional
     * attributes of the settings.
     *
     * @param Product $product
     *
     * @return array<string, string> the values by label
     */
    private function getAttributeValues(Product $product): array
    {
        $values = [];
        $additionalAttributeCodes = $this->config->getProductAttributes($product->getStoreId());

        foreach ($product->getAttributes() as $attribute) {
            if (! $attribute instanceof Attribute || ! ($attribute->getIsVisibleOnFront() ||
                    in_array($attribute->getAttributeCode(), $additionalAttributeCodes, true))) {
                continue;
            }

            $value = $attribute->getFrontend()->getValue($product);

            $value = $this->summarize($value instanceof Phrase ? $value->render() : $value);
            $label = $this->summarize($attribute->getStoreLabel());

            if ($value !== '' && $label !== '') {
                $values[ $label ] = $value;
            }
        }

        return $values;
    }

    /**
     * Returns the HTML attribute of the product as Markdown, with the directives of Magento processed.
     *
     * @param Product $product
     * @param string $attributeCode
     *
     * @return string
     */
    private function convertAttribute(Product $product, string $attributeCode): string
    {
        $html = $product->getData($attributeCode);

        if (! is_string($html) || trim($html) === '') {
            return '';
        }

        try {
            $processed = $this->outputHelper->productAttribute($product, $html, $attributeCode);
        } catch (LocalizedException) {
            // the content without processed directives
            $processed = $html;
        }

        return $this->converter->convert($processed);
    }

    /**
     * Returns the value as plain text of one line without limit.
     *
     * @param mixed $value
     *
     * @return string
     */
    private function summarize(mixed $value): string
    {
        return $this->text->summarize($value, 0);
    }
}
