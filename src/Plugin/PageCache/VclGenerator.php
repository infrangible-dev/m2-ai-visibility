<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Plugin\PageCache;

use Magento\PageCache\Model\VclGeneratorInterface;

/**
 * Keeps the canonical link (Link header) of the Markdown versions of pages in the VCL that Magento generates for
 * Varnish (bin/magento varnish:vcl:generate and the export in the admin). Magento's VCL removes the Link header of all
 * responses, so search engines would index the Markdown versions next to the HTML pages.
 */
class VclGenerator
{
    /** The line of Magento's VCL that removes the Link header. */
    public const UNSET_LINK = 'unset resp.http.Link;';

    /** The rule that removes the Link header of all responses except the Markdown versions. */
    public const UNSET_LINK_EXCEPT_MARKDOWN = <<<'VCL'
# the canonical link of the Markdown versions of pages (Infrangible AI Visibility)
    if (resp.http.Content-Type !~ "^text/markdown") {
        unset resp.http.Link;
    }
VCL;

    /**
     * Removes the Link header only from responses that are no Markdown.
     *
     * @param VclGeneratorInterface $subject
     * @param string $result
     *
     * @return string
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterGenerateVcl(VclGeneratorInterface $subject, string $result): string
    {
        return str_replace(self::UNSET_LINK, self::UNSET_LINK_EXCEPT_MARKDOWN, $result);
    }
}
