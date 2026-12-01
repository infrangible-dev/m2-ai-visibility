<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Controller;

use Infrangible\AiVisibility\Model\Config;
use Infrangible\AiVisibility\Model\MarkdownUrl;
use Magento\Framework\App\Action\Forward;
use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\RouterInterface;

/**
 * Routes /llms.txt, /llms-full.txt, the IndexNow key file and the Markdown versions of pages (their URL with ".md") to
 * the controllers of the module.
 */
class Router implements RouterInterface
{
    /** The front name of the routes of the module. */
    public const FRONT_NAME = 'aivisibility';

    /**
     * @param ActionFactory $actionFactory
     * @param Config $config
     * @param MarkdownUrl $markdownUrl
     */
    public function __construct(
        protected ActionFactory $actionFactory,
        protected Config $config,
        protected MarkdownUrl $markdownUrl
    ) {
    }

    /**
     * Forwards the request to a controller of the module if its path is one of the files of the module.
     *
     * @param RequestInterface $request
     *
     * @return ActionInterface|null
     */
    public function match(RequestInterface $request): ?ActionInterface
    {
        if (! $request instanceof Http) {
            return null;
        }

        $path = trim($request->getPathInfo(), '/');

        if ($path === 'llms.txt' || $path === 'llms-full.txt') {
            if ($path === 'llms.txt' ? ! $this->config->isLlmsTxtEnabled() : ! $this->config->isLlmsFullTxtEnabled()) {
                return null;
            }

            return $this->forward($request, 'llms', 'index', ['full' => $path === 'llms-full.txt' ? '1' : '0']);
        }

        if ($this->config->isIndexNowEnabled() && $path === $this->config->getIndexNowKey() . '.txt') {
            return $this->forward($request, 'indexnow', 'key', []);
        }

        if (str_ends_with($path, MarkdownUrl::SUFFIX) && $this->config->isMarkdownEnabled()) {
            $page = $this->markdownUrl->findPage(substr($path, 0, -strlen(MarkdownUrl::SUFFIX)));

            if ($page !== null) {
                return $this->forward(
                    $request,
                    'markdown',
                    'view',
                    ['type' => $page[ 'type' ], 'id' => (string)$page[ 'id' ]]
                );
            }
        }

        return null;
    }

    /**
     * Forwards the request to a controller of the module.
     *
     * @param Http $request
     * @param string $controller
     * @param string $action
     * @param array $params
     *
     * @phpstan-param array<string, string> $params
     *
     * @return ActionInterface
     */
    private function forward(Http $request, string $controller, string $action, array $params): ActionInterface
    {
        // the standard router dispatches the internal path, this router does not match it again
        $request->setPathInfo(sprintf('/%s/%s/%s', self::FRONT_NAME, $controller, $action));
        $request->setParams($params);

        return $this->actionFactory->create(Forward::class);
    }
}
