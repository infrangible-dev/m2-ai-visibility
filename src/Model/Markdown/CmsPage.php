<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model\Markdown;

use Exception;
use Infrangible\AiVisibility\Model\Text;
use Magento\Cms\Api\Data\PageInterface;
use Magento\Cms\Model\Template\FilterProvider;

/**
 * The Markdown version of a CMS page: heading and content with widgets and directives processed.
 */
class CmsPage
{
    /**
     * @param Converter $converter
     * @param Text $text
     * @param FilterProvider $filterProvider
     */
    public function __construct(
        protected Converter $converter,
        protected Text $text,
        protected FilterProvider $filterProvider
    ) {
    }

    /**
     * Returns the content of the page as Markdown, without heading.
     *
     * @param PageInterface $page
     *
     * @return string
     */
    public function renderContent(PageInterface $page): string
    {
        $html = $page->getContent();

        if (! is_string($html) || trim($html) === '') {
            return '';
        }

        try {
            $processed = $this->filterProvider->getPageFilter()->filter($html);
        } catch (Exception) {
            // the content without processed directives
            $processed = $html;
        }

        return $this->converter->convert($processed);
    }

    /**
     * Returns the page as Markdown.
     *
     * @param PageInterface $page
     *
     * @return string
     */
    public function render(PageInterface $page): string
    {
        $heading = $this->text->summarize($page->getContentHeading(), 0);

        if ($heading === '') {
            $heading = $this->text->summarize($page->getTitle(), 0);
        }

        $content = $this->renderContent($page);

        return '# ' . $heading . ($content !== '' ? "\n\n" . $content : '') . "\n";
    }
}
