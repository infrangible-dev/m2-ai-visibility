<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Test\Unit;

use Infrangible\AiVisibility\Model\Config;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests with settings of the stores.
 */
abstract class ConfigTestCase extends TestCase
{
    /**
     * Creates the settings with the values by path of the module section, of all stores or by store ID.
     *
     * @param array<string, string> $values values of all stores by path in the section of the module
     * @param array<int, array<string, string>> $storeValues values by store ID and path, before those of all stores
     *
     * @return Config
     */
    protected function createConfig(array $values, array $storeValues = []): Config
    {
        $value = static function (string $path, int|string|null $storeId) use ($values, $storeValues): ?string {
            $path = substr($path, strlen(Config::SECTION) + 1);

            return $storeValues[ (int)$storeId ][ $path ] ?? $values[ $path ] ?? null;
        };

        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(
            fn(string $path, string $scope = 'default', int|string|null $storeId = null): ?string => $value(
                $path,
                $storeId
            )
        );
        $scopeConfig->method('isSetFlag')->willReturnCallback(
            fn(string $path, string $scope = 'default', int|string|null $storeId = null): bool => $value(
                $path,
                $storeId
            ) === '1'
        );

        return new Config($scopeConfig);
    }
}
