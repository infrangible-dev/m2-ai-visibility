<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model;

/**
 * Turns values into plain texts of one line for the link lists of llms.txt.
 */
class Text
{
    /** The maximum number of characters of descriptions in link lists. */
    public const SUMMARY_LENGTH = 200;

    /**
     * Returns the value as plain text of one line, shortened at the end of a word with an ellipsis.
     *
     * @param mixed $value
     * @param int $maxLength the maximum number of characters, 0 for no limit
     *
     * @return string an empty text for values that are no text or number
     */
    public function summarize(mixed $value, int $maxLength = self::SUMMARY_LENGTH): string
    {
        if (! is_scalar($value) || is_bool($value)) {
            return '';
        }

        // tags followed directly by text, such as "</p><p>", separate words
        $text = strip_tags(str_replace('<', ' <', (string)$value));
        // phpcs:ignore Magento2.Functions.DiscouragedFunction -- plain text for Markdown, not output as HTML
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);

        if ($maxLength <= 0 || mb_strlen($text) <= $maxLength) {
            return $text;
        }

        $shortened = mb_substr($text, 0, $maxLength);
        $lastSpace = mb_strrpos($shortened, ' ');

        if ($lastSpace !== false && $lastSpace >= $maxLength / 2) {
            $shortened = mb_substr($shortened, 0, $lastSpace);
        }

        return rtrim($shortened, " ,;:-") . '…';
    }
}
