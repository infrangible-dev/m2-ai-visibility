<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Plugin\Framework\App;

use Infrangible\AiVisibility\Model\Config;
use Infrangible\AiVisibility\Model\MarkdownUrl;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Result\Page;

/**
 * Links product, category and CMS pages to their Markdown versions: <link rel="alternate" type="text/markdown">.
 */
class MarkdownLink
{
    /**
     * @param Config $config
     * @param MarkdownUrl $markdownUrl
     * @param RequestInterface $request
     * @param UrlInterface $urlBuilder
     */
    public function __construct(
        protected Config $config,
        protected MarkdownUrl $markdownUrl,
        protected RequestInterface $request,
        protected UrlInterface $urlBuilder
    ) {
    }

    /**
     * Adds the link to the page if its URL has a Markdown version.
     *
     * @param ActionInterface $subject
     * @param mixed $result
     *
     * @return mixed
     * @noinspection PhpUnusedParameterInspection the signature of the plugin is given
     */
    public function afterExecute(ActionInterface $subject, mixed $result): mixed
    {
        if (! $result instanceof Page || ! $this->request instanceof Http || ! $this->config->isMarkdownEnabled()) {
            return $result;
        }

        // the path that the visitor requested, before Magento resolved its URL rewrite
        $path = trim($this->request->getOriginalPathInfo(), '/');

        if ($this->markdownUrl->findPage($path) === null) {
            return $result;
        }

        $result->getConfig()->addRemotePageAsset(
            $this->urlBuilder->getDirectUrl($path . MarkdownUrl::SUFFIX),
            'markdown',
            ['attributes' => ['rel' => 'alternate', 'type' => 'text/markdown']]
        );

        return $result;
    }
}
