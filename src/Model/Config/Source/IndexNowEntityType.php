<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model\Config\Source;

use Infrangible\AiVisibility\Model\IndexNow\Queue;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * The types of the pages in the IndexNow queue.
 */
class IndexNowEntityType implements OptionSourceInterface
{
    /**
     * Returns the labels by entity type.
     *
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            Queue::ENTITY_PRODUCT  => __('Product')->render(),
            Queue::ENTITY_CATEGORY => __('Category')->render(),
            Queue::ENTITY_CMS_PAGE => __('CMS Page')->render()
        ];
    }

    /**
     * Returns the entity types as options.
     *
     * @return list<array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $options = [];

        foreach ($this->toArray() as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }

        return $options;
    }
}
