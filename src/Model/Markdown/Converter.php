<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model\Markdown;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Converts HTML content into Markdown: headings, paragraphs, lists, links, images, emphasis, quotes, code and tables.
 *
 * Scripts, styles, forms and other elements without content for readers are left out; unknown elements keep their
 * text.
 */
class Converter
{
    /** Elements whose content is left out. */
    private const SKIPPED_ELEMENTS = [
        'script',
        'style',
        'noscript',
        'template',
        'form',
        'input',
        'select',
        'textarea',
        'button',
        'iframe',
        'svg',
        'head'
    ];

    /** Elements that form a block of their own. */
    private const BLOCK_ELEMENTS = [
        'p',
        'div',
        'section',
        'article',
        'header',
        'footer',
        'main',
        'aside',
        'nav',
        'figure',
        'figcaption',
        'address',
        'dl',
        'dt',
        'dd'
    ];

    /**
     * Converts the HTML into Markdown.
     *
     * @param string $html
     *
     * @return string
     */
    public function convert(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');

        $previous = libxml_use_internal_errors(true);
        // the XML declaration makes libxml read the HTML as UTF-8
        $document->loadHTML(
            '<?xml encoding="UTF-8"><body>' . $html . '</body>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $document->getElementsByTagName('body')->item(0);

        return $body === null ? '' : $this->cleanBlocks($this->convertChildren($body));
    }

    /**
     * Converts the children of the node.
     *
     * @param DOMNode $node
     *
     * @return string
     */
    private function convertChildren(DOMNode $node): string
    {
        $markdown = '';

        foreach ($node->childNodes as $child) {
            $markdown .= $this->convertNode($child);
        }

        return $markdown;
    }

    /**
     * Converts a node.
     *
     * @param DOMNode $node
     *
     * @return string
     */
    private function convertNode(DOMNode $node): string
    {
        if ($node instanceof DOMText) {
            return $this->escapeMarkdown(preg_replace('/\s+/u', ' ', $node->wholeText) ?? $node->wholeText);
        }

        if (! $node instanceof DOMElement) {
            return '';
        }

        $name = strtolower($node->tagName);

        if (in_array($name, self::SKIPPED_ELEMENTS, true)) {
            return '';
        }

        if (preg_match('/^h([1-6])$/', $name, $matches) === 1) {
            $text = $this->inline($this->convertChildren($node));

            return $text === '' ? '' : "\n\n" . str_repeat('#', (int)$matches[ 1 ]) . ' ' . $text . "\n\n";
        }

        return match ($name) {
            'br' => "  \n",
            'hr' => "\n\n---\n\n",
            'strong', 'b' => $this->wrap($this->convertChildren($node), '**'),
            'em', 'i' => $this->wrap($this->convertChildren($node), '*'),
            'code' => $this->wrap(trim($node->textContent), '`'),
            'pre' => "\n\n```\n" . trim($node->textContent, "\n") . "\n```\n\n",
            'a' => $this->convertLink($node),
            'img' => $this->convertImage($node),
            'ul', 'ol' => $this->convertList($node, $name === 'ol', 0),
            'blockquote' => $this->convertQuote($node),
            'table' => $this->convertTable($node),
            default => in_array($name, self::BLOCK_ELEMENTS, true) ?
                "\n\n" . trim($this->convertChildren($node)) . "\n\n" : $this->convertChildren($node)
        };
    }

    /**
     * Converts a link; links without URL or with a script keep their text.
     *
     * @param DOMElement $element
     *
     * @return string
     */
    private function convertLink(DOMElement $element): string
    {
        $text = $this->inline($this->convertChildren($element));
        $href = trim($element->getAttribute('href'));

        if ($href === '' || str_starts_with($href, '#') || preg_match('/^javascript:/i', $href) === 1) {
            return $text;
        }

        return sprintf('[%s](%s)', $text !== '' ? $text : $href, $this->encodeUrl($href));
    }

    /**
     * Converts an image with its alternative text; images without URL are left out.
     *
     * @param DOMElement $element
     *
     * @return string
     */
    private function convertImage(DOMElement $element): string
    {
        $src = trim($element->getAttribute('src'));

        if ($src === '' || str_starts_with($src, 'data:')) {
            return '';
        }

        return sprintf('![%s](%s)', $this->escapeMarkdown(trim($element->getAttribute('alt'))), $this->encodeUrl($src));
    }

    /**
     * Converts a list with its nested lists.
     *
     * @param DOMElement $element
     * @param bool $ordered
     * @param int $level the nesting level, 0 for a list that is not nested
     *
     * @return string
     */
    private function convertList(DOMElement $element, bool $ordered, int $level): string
    {
        $lines = [];
        $number = 1;
        $indent = str_repeat('  ', $level);

        foreach ($element->childNodes as $item) {
            if (! $item instanceof DOMElement || strtolower($item->tagName) !== 'li') {
                continue;
            }

            $text = '';
            $nestedLists = '';

            foreach ($item->childNodes as $child) {
                if ($child instanceof DOMElement && in_array(strtolower($child->tagName), ['ul', 'ol'], true)) {
                    $nestedLists .= "\n" . $this->convertList($child, strtolower($child->tagName) === 'ol', $level + 1);
                } else {
                    $text .= $this->convertNode($child);
                }
            }

            $marker = $ordered ? ($number++) . '.' : '-';
            $lines[] = $indent . $marker . ' ' . $this->inline($text) . rtrim($nestedLists, "\n");
        }

        $list = implode("\n", $lines);

        return $level === 0 ? "\n\n" . $list . "\n\n" : $list;
    }

    /**
     * Converts a quote.
     *
     * @param DOMElement $element
     *
     * @return string
     */
    private function convertQuote(DOMElement $element): string
    {
        $text = $this->cleanBlocks($this->convertChildren($element));

        if ($text === '') {
            return '';
        }

        return "\n\n" . implode("\n", array_map(
            static fn(string $line): string => rtrim('> ' . $line),
            explode("\n", $text)
        )) . "\n\n";
    }

    /**
     * Converts a table; the first row is the header.
     *
     * @param DOMElement $element
     *
     * @return string
     */
    private function convertTable(DOMElement $element): string
    {
        $rows = [];

        foreach ($element->getElementsByTagName('tr') as $row) {
            $cells = [];

            foreach ($row->childNodes as $cell) {
                if ($cell instanceof DOMElement && in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                    $cells[] = str_replace('|', '\|', $this->inline($this->convertChildren($cell)));
                }
            }

            if (count($cells) > 0) {
                $rows[] = $cells;
            }
        }

        if (count($rows) === 0) {
            return '';
        }

        $columns = max(array_map('count', $rows));
        $lines = [];

        foreach ($rows as $index => $cells) {
            $lines[] = '| ' . implode(' | ', array_pad($cells, $columns, '')) . ' |';

            if ($index === 0) {
                $lines[] = '|' . str_repeat(' --- |', $columns);
            }
        }

        return "\n\n" . implode("\n", $lines) . "\n\n";
    }

    /**
     * Wraps the text in a Markdown marker, with spaces outside of the marker.
     *
     * @param string $text
     * @param string $marker
     *
     * @return string
     */
    private function wrap(string $text, string $marker): string
    {
        $trimmed = trim($text);

        if ($trimmed === '') {
            return $text;
        }

        $before = $text !== ltrim($text) ? ' ' : '';
        $after = $text !== rtrim($text) ? ' ' : '';

        return $before . $marker . $trimmed . $marker . $after;
    }

    /**
     * Turns text with blocks into one line.
     *
     * @param string $text
     *
     * @return string
     */
    private function inline(string $text): string
    {
        return trim(preg_replace('/\s*\n\s*/', ' ', $text) ?? $text);
    }

    /**
     * Escapes characters that Markdown would read as formatting.
     *
     * @param string $text
     *
     * @return string
     */
    private function escapeMarkdown(string $text): string
    {
        return preg_replace('/([\\\\`*_\[\]])/', '\\\\$1', $text) ?? $text;
    }

    /**
     * Escapes spaces and parentheses in URLs.
     *
     * @param string $url
     *
     * @return string
     */
    private function encodeUrl(string $url): string
    {
        return str_replace([' ', '(', ')'], ['%20', '%28', '%29'], $url);
    }

    /**
     * Removes spaces at the start of lines of blocks and keeps at most one empty line between blocks.
     *
     * @param string $markdown
     *
     * @return string
     */
    private function cleanBlocks(string $markdown): string
    {
        $lines = array_map(
            static fn(string $line): string => preg_match('/^ +(- |\d+\. )/', $line) === 1 ? rtrim($line, ' ') :
                ltrim(rtrim($line, " \t") === '' ? '' : $line, ' '),
            explode("\n", $markdown)
        );

        // keep the two spaces of line breaks
        $lines = array_map(
            static fn(string $line): string => str_ends_with($line, '  ') ? rtrim($line) . '  ' : rtrim($line),
            $lines
        );

        return trim(preg_replace('/\n{3,}/', "\n\n", implode("\n", $lines)) ?? '');
    }
}
