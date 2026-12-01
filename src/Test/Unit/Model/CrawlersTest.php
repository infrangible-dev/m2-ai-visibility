<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Test\Unit\Model;

use Infrangible\AiVisibility\Model\Config\Source\CrawlerRule;
use Infrangible\AiVisibility\Model\Crawlers;
use Infrangible\AiVisibility\Plugin\Robots\Model\Robots;
use Infrangible\AiVisibility\Test\Unit\ConfigTestCase;
use Magento\Robots\Model\Robots as RobotsModel;

/**
 * Tests the rules for AI crawlers in robots.txt.
 */
class CrawlersTest extends ConfigTestCase
{
    /**
     * Groups with a rule get a block, groups without rule none, further rules come last.
     */
    public function testAddsTheRulesToRobotsTxt(): void
    {
        $crawlers = new Crawlers(
            $this->createConfig(
                [
                    'crawlers/training' => CrawlerRule::BLOCK,
                    'crawlers/user'     => CrawlerRule::ALLOW,
                    'crawlers/custom'   => "User-agent: ExampleBot\r\nDisallow: /checkout/"
                ]
            )
        );

        $expectedRules = "User-agent: GPTBot\nUser-agent: ClaudeBot\nUser-agent: Google-Extended\n" .
            "User-agent: Applebot-Extended\nUser-agent: CCBot\nUser-agent: Bytespider\n" .
            "User-agent: meta-externalagent\nDisallow: /\n\n" .
            "User-agent: ChatGPT-User\nUser-agent: Claude-User\nUser-agent: Perplexity-User\nAllow: /\n\n" .
            "User-agent: ExampleBot\nDisallow: /checkout/";

        $this->assertSame($expectedRules, $crawlers->getRobotsRules());

        $plugin = new Robots($crawlers);
        $robots = $this->createStub(RobotsModel::class);

        $this->assertSame(
            "User-agent: *\nDisallow: /checkout/\n\n" . $expectedRules . "\n",
            $plugin->afterGetData($robots, "User-agent: *\nDisallow: /checkout/\n")
        );
        $this->assertSame($expectedRules . "\n", $plugin->afterGetData($robots, null));
    }

    /**
     * Without rules robots.txt stays as it is.
     */
    public function testKeepsRobotsTxtWithoutRules(): void
    {
        $plugin = new Robots(new Crawlers($this->createConfig([])));

        $this->assertSame(
            "User-agent: *\n",
            $plugin->afterGetData($this->createStub(RobotsModel::class), "User-agent: *\n")
        );
    }
}
