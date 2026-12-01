<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Test\Unit\Model\Markdown;

use Infrangible\AiVisibility\Model\Markdown\Converter;
use PHPUnit\Framework\TestCase;

/**
 * Tests the conversion of HTML into Markdown.
 */
class ConverterTest extends TestCase
{
    /**
     * Headings, paragraphs, emphasis, links, images and line breaks become Markdown.
     */
    public function testConvertsTextElements(): void
    {
        $html = '<h2>About   us</h2><p>We sell <strong>bags</strong> and <em>gear</em>.<br>Since 2026.</p>' .
            '<p><a href="https://shop.test/bags.html">All bags</a> <a href="#">Top</a> ' .
            '<a href="javascript:void(0)">Script</a></p><p><img src="https://shop.test/a b.jpg" alt="A bag"></p>' .
            '<script>alert(1)</script><style>p {}</style><p>Price: 5 * 2_000 [net]</p>';

        $this->assertSame(
            "## About us\n\nWe sell **bags** and *gear*.  \nSince 2026.\n\n" .
            "[All bags](https://shop.test/bags.html) Top Script\n\n![A bag](https://shop.test/a%20b.jpg)\n\n" .
            'Price: 5 \* 2\_000 \[net\]',
            (new Converter())->convert($html)
        );
    }

    /**
     * Lists, nested lists, quotes, code and tables become Markdown.
     */
    public function testConvertsBlocks(): void
    {
        $html = '<ul><li>Bags<ul><li>Duffle</li><li>Backpack</li></ul></li><li><b>Gear</b></li></ul>' .
            '<ol><li>First</li><li>Second</li></ol><blockquote><p>Good bag.</p></blockquote>' .
            '<pre>a = 1</pre><p>Use <code>gear</code>.</p>' .
            '<table><tr><th>Size</th><th>Price</th></tr><tr><td>S | M</td><td>10</td></tr></table>';

        $this->assertSame(
            "- Bags\n  - Duffle\n  - Backpack\n- **Gear**\n\n1. First\n2. Second\n\n> Good bag.\n\n```\na = 1\n```" .
            "\n\nUse `gear`.\n\n| Size | Price |\n| --- | --- |\n| S \| M | 10 |",
            (new Converter())->convert($html)
        );
    }

    /**
     * Empty HTML gives an empty text.
     */
    public function testConvertsEmptyHtml(): void
    {
        $this->assertSame('', (new Converter())->convert(" \n"));
        $this->assertSame('', (new Converter())->convert('<script>alert(1)</script>'));
    }
}
