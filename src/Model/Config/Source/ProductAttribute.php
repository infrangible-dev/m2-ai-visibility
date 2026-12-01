<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model\Config\Source;

use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use Magento\Catalog\Model\ResourceModel\Product\Attribute\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * The product attributes with a label, with their code as value, sorted by label.
 */
class ProductAttribute implements OptionSourceInterface
{
    /**
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(protected CollectionFactory $collectionFactory)
    {
    }

    /**
     * Returns the options for a select field: "Label (code)".
     *
     * @return list<array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $collection = $this->collectionFactory->create();

        $collection->addFieldToFilter('frontend_label', ['neq' => '']);
        $collection->setOrder('frontend_label', 'ASC');

        $options = [];

        foreach ($collection as $attribute) {
            $attributeCode = $attribute instanceof Attribute ? $attribute->getAttributeCode() : null;

            if (is_string($attributeCode) && $attributeCode !== '') {
                $options[] = [
                    'value' => $attributeCode,
                    'label' => sprintf('%s (%s)', $attribute->getDefaultFrontendLabel(), $attributeCode)
                ];
            }
        }

        return $options;
    }
}
