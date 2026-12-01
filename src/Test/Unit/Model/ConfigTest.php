<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Test\Unit\Model;

use Infrangible\AiVisibility\Model\Config;
use Infrangible\AiVisibility\Model\Config\Source\CrawlerRule;
use Infrangible\AiVisibility\Test\Unit\ConfigTestCase;

/**
 * Tests the settings.
 */
class ConfigTest extends ConfigTestCase
{
    /**
     * The settings are read per store, with defaults for invalid values.
     */
    public function testReadsTheSettings(): void
    {
        $config = $this->createConfig(
            [
                'llms/enable'        => '1',
                'llms/full'          => '1',
                'llms/description'   => ' Bags and gear. ',
                'llms/product_limit' => 'many',
                'crawlers/training'  => CrawlerRule::BLOCK,
                'crawlers/search'    => 'maybe',
                'markdown/enable'    => '1',
                'indexnow/enable'    => '1'
            ],
            [2 => ['llms/enable' => '0', 'llms/product_limit' => '0', 'indexnow/key' => 'abcdef12']]
        );

        $this->assertTrue($config->isLlmsTxtEnabled(1));
        $this->assertTrue($config->isLlmsFullTxtEnabled(1));
        $this->assertFalse($config->isLlmsFullTxtEnabled(2));
        $this->assertSame('Bags and gear.', $config->getLlmsDescription());
        $this->assertSame(Config::DEFAULT_PRODUCT_LIMIT, $config->getProductLimit(1));
        $this->assertSame(0, $config->getProductLimit(2));
        $this->assertSame(CrawlerRule::BLOCK, $config->getCrawlerRule('training'));
        $this->assertSame(CrawlerRule::NOT_SET, $config->getCrawlerRule('search'));
        $this->assertTrue($config->isMarkdownEnabled());
        // IndexNow needs a key
        $this->assertFalse($config->isIndexNowEnabled(1));
        $this->assertTrue($config->isIndexNowEnabled(2));
        $this->assertSame('abcdef12', $config->getIndexNowKey(2));
    }

    /**
     * The additional attributes of the Markdown versions are a list of codes without empty entries.
     */
    public function testReadsTheAdditionalAttributes(): void
    {
        $config = $this->createConfig(['markdown/attributes' => 'technique, support,,width'], [2 => []]);

        $this->assertSame(['technique', 'support', 'width'], $config->getProductAttributes(1));
        $this->assertSame([], $this->createConfig([])->getProductAttributes(1));
    }
}
