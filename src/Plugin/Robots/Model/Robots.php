<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Plugin\Robots\Model;

use Infrangible\AiVisibility\Model\Crawlers;
use Magento\Robots\Model\Robots as Subject;

/**
 * Adds the rules for AI crawlers to the robots.txt of Magento.
 */
class Robots
{
    /**
     * @param Crawlers $crawlers
     */
    public function __construct(protected Crawlers $crawlers)
    {
    }

    /**
     * Appends the rules of the current store to the custom instructions.
     *
     * @param Subject $subject
     * @param mixed $result
     *
     * @return mixed
     * @noinspection PhpUnusedParameterInspection the signature of the plugin is given
     */
    public function afterGetData(Subject $subject, mixed $result): mixed
    {
        $rules = $this->crawlers->getRobotsRules();

        if ($rules === '') {
            return $result;
        }

        $instructions = is_string($result) ? rtrim($result) : '';

        return ($instructions !== '' ? $instructions . "\n\n" : '') . $rules . "\n";
    }
}
