<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * The rules for a group of AI crawlers in robots.txt.
 */
class CrawlerRule implements OptionSourceInterface
{
    /** No rule: the crawlers follow the rules for all user agents. */
    public const NOT_SET = '';

    /** The crawlers may read the whole shop. */
    public const ALLOW = 'allow';

    /** The crawlers must not read the shop. */
    public const BLOCK = 'block';

    /**
     * Returns the rules as options.
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::NOT_SET, 'label' => __('Not Set')],
            ['value' => self::ALLOW, 'label' => __('Allow')],
            ['value' => self::BLOCK, 'label' => __('Block')]
        ];
    }
}
