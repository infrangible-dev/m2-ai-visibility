<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Test\Unit\Model;

use Infrangible\AiVisibility\Model\Text;
use PHPUnit\Framework\TestCase;

/**
 * Tests the summaries of the link lists.
 */
class TextTest extends TestCase
{
    /**
     * HTML becomes one line of plain text, long texts end at a word with an ellipsis.
     */
    public function testSummarizes(): void
    {
        $text = new Text();

        $this->assertSame(
            'Soft & warm. Made in Italy.',
            $text->summarize("<p>Soft &amp; warm.</p><p>Made in\nItaly.</p>")
        );
        $this->assertSame('Joust Duffle…', $text->summarize('Joust Duffle Bag', 15));
        $this->assertSame('Joust Duffle Bag', $text->summarize('Joust Duffle Bag', 0));
        $this->assertSame('', $text->summarize(null));
        $this->assertSame('', $text->summarize(false));
    }
}
