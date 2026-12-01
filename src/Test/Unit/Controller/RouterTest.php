<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Test\Unit\Controller;

use Infrangible\AiVisibility\Controller\Router;
use Infrangible\AiVisibility\Model\MarkdownUrl;
use Infrangible\AiVisibility\Test\Unit\ConfigTestCase;
use Magento\Framework\App\Action\Forward;
use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\Request\Http;

/**
 * Tests the routes of llms.txt, the IndexNow key file and the Markdown pages.
 */
class RouterTest extends ConfigTestCase
{
    /**
     * Creates the router with the settings; the path "joust-duffle-bag.html" belongs to product 5.
     *
     * @param array<string, string> $values
     *
     * @return Router
     */
    private function createRouter(array $values): Router
    {
        $actionFactory = $this->createStub(ActionFactory::class);
        $actionFactory->method('create')->willReturn($this->createStub(Forward::class));

        $markdownUrl = $this->createStub(MarkdownUrl::class);
        $markdownUrl->method('findPage')->willReturnCallback(
            fn(string $path): ?array => $path === 'joust-duffle-bag.html' ? ['type' => 'product', 'id' => 5] : null
        );

        return new Router($actionFactory, $this->createConfig($values), $markdownUrl);
    }

    /**
     * Routes the path and returns the internal path and the parameters, or null if it does not match.
     *
     * @param Router $router
     * @param string $path
     *
     * @return array|null
     * @phpstan-return array{string, array<int|string, mixed>}|null
     */
    private function route(Router $router, string $path): ?array
    {
        $routed = [];

        $request = $this->createStub(Http::class);
        $request->method('getPathInfo')->willReturn($path);
        $request->method('setPathInfo')->willReturnCallback(
            function (string $pathInfo) use (&$routed, $request): Http {
                $routed[ 0 ] = $pathInfo;

                return $request;
            }
        );
        $request->method('setParams')->willReturnCallback(
            function (array $params) use (&$routed, $request): Http {
                $routed[ 1 ] = $params;

                return $request;
            }
        );

        if ($router->match($request) === null) {
            return null;
        }

        $pathInfo = $routed[ 0 ] ?? null;
        $params = $routed[ 1 ] ?? null;

        return is_string($pathInfo) && is_array($params) ? [$pathInfo, $params] : null;
    }

    /**
     * The files of the module are routed to its controllers if they are enabled.
     */
    public function testRoutesTheFilesOfTheModule(): void
    {
        $router = $this->createRouter(
            [
                'llms/enable'     => '1',
                'llms/full'       => '1',
                'markdown/enable' => '1',
                'indexnow/enable' => '1',
                'indexnow/key'    => 'abcdef12'
            ]
        );

        $this->assertSame(['/aivisibility/llms/index', ['full' => '0']], $this->route($router, '/llms.txt'));
        $this->assertSame(['/aivisibility/llms/index', ['full' => '1']], $this->route($router, '/llms-full.txt'));
        $this->assertSame(['/aivisibility/indexnow/key', []], $this->route($router, '/abcdef12.txt'));
        $this->assertSame(
            ['/aivisibility/markdown/view', ['type' => 'product', 'id' => '5']],
            $this->route($router, '/joust-duffle-bag.html.md')
        );
        $this->assertNull($this->route($router, '/joust-duffle-bag.html'));
        $this->assertNull($this->route($router, '/missing.html.md'));
        $this->assertNull($this->route($router, '/other.txt'));
    }

    /**
     * Disabled files are not routed.
     */
    public function testSkipsDisabledFiles(): void
    {
        $router = $this->createRouter(['llms/enable' => '1', 'indexnow/key' => 'abcdef12']);

        $this->assertNotNull($this->route($router, '/llms.txt'));
        $this->assertNull($this->route($router, '/llms-full.txt'));
        $this->assertNull($this->route($router, '/abcdef12.txt'));
        $this->assertNull($this->route($router, '/joust-duffle-bag.html.md'));
    }
}
