<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Test\Unit\Plugin\PageCache;

use Infrangible\AiVisibility\Plugin\PageCache\VclGenerator;
use Magento\PageCache\Model\VclGeneratorInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests the Link header of the Markdown versions in the VCL of Varnish.
 */
class VclGeneratorTest extends TestCase
{
    /**
     * Magento's rule that removes the Link header keeps it for Markdown.
     */
    public function testKeepsTheLinkHeaderOfMarkdown(): void
    {
        $vcl = "sub vcl_deliver {\n    unset resp.http.Via;\n    unset resp.http.Link;\n}\n";

        $this->assertSame(
            "sub vcl_deliver {\n    unset resp.http.Via;\n" .
            "    # the canonical link of the Markdown versions of pages (Infrangible AI Visibility)\n" .
            "    if (resp.http.Content-Type !~ \"^text/markdown\") {\n" .
            "        unset resp.http.Link;\n" .
            "    }\n}\n",
            (new VclGenerator())->afterGenerateVcl($this->createStub(VclGeneratorInterface::class), $vcl)
        );
    }

    /**
     * A VCL without the rule stays as it is.
     */
    public function testKeepsOtherVcl(): void
    {
        $vcl = "sub vcl_deliver {\n    unset resp.http.Via;\n}\n";

        $this->assertSame(
            $vcl,
            (new VclGenerator())->afterGenerateVcl($this->createStub(VclGeneratorInterface::class), $vcl)
        );
    }
}
