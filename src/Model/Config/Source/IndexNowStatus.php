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
 * The statuses of the entries of the IndexNow queue.
 */
class IndexNowStatus implements OptionSourceInterface
{
    /**
     * Returns the labels by status.
     *
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            Queue::STATUS_PENDING => __('Pending')->render(),
            Queue::STATUS_SENT    => __('Sent')->render(),
            Queue::STATUS_FAILED  => __('Failed')->render(),
            Queue::STATUS_SKIPPED => __('Skipped')->render()
        ];
    }

    /**
     * Returns the statuses as options.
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
