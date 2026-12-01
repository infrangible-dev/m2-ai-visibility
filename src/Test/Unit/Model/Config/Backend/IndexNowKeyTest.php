<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Test\Unit\Model\Config\Backend;

use Infrangible\AiVisibility\Model\Config\Backend\IndexNowKey;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionException;

/**
 * Tests the IndexNow key.
 */
class IndexNowKeyTest extends TestCase
{
    /**
     * Creates the backend model without its dependencies, which the key check does not need.
     *
     * @return IndexNowKey
     * @throws ReflectionException
     */
    private function createBackend(): object
    {
        return (new ReflectionClass(IndexNowKey::class))->newInstanceWithoutConstructor();
    }

    /**
     * Empty keys are generated, entered keys are kept.
     *
     * @throws LocalizedException
     * @throws ReflectionException
     */
    public function testGeneratesEmptyKeys(): void
    {
        $backend = $this->createBackend();

        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $backend->normalizeKey(' '));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $backend->normalizeKey(null));
        $this->assertSame('my-key-2026', $backend->normalizeKey(' my-key-2026 '));
    }

    /**
     * Keys with other characters or a wrong length are rejected.
     *
     * @throws LocalizedException
     * @throws ReflectionException
     */
    public function testRejectsInvalidKeys(): void
    {
        $this->expectException(LocalizedException::class);

        $this->createBackend()->normalizeKey('short');
    }
}
