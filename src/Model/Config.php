<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model;

use Infrangible\AiVisibility\Model\Config\Source\CrawlerRule;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The settings of the module, by default of the current store.
 */
class Config
{
    /** The section of the settings. */
    public const SECTION = 'infrangible_aivisibility';

    /** The path of the IndexNow key. */
    public const PATH_INDEXNOW_KEY = self::SECTION . '/indexnow/key';

    /** The number of products in llms.txt if the setting is empty. */
    public const DEFAULT_PRODUCT_LIMIT = 100;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(protected ScopeConfigInterface $scopeConfig)
    {
    }

    /**
     * Checks whether /llms.txt is served.
     *
     * @param int|string|null $storeId
     *
     * @return bool
     */
    public function isLlmsTxtEnabled(int|string|null $storeId = null): bool
    {
        return $this->isSetFlag('llms/enable', $storeId);
    }

    /**
     * Checks whether /llms-full.txt is served.
     *
     * @param int|string|null $storeId
     *
     * @return bool
     */
    public function isLlmsFullTxtEnabled(int|string|null $storeId = null): bool
    {
        return $this->isLlmsTxtEnabled($storeId) && $this->isSetFlag('llms/full', $storeId);
    }

    /**
     * Returns the description of the shop for llms.txt.
     *
     * @param int|string|null $storeId
     *
     * @return string an empty text if none is set
     */
    public function getLlmsDescription(int|string|null $storeId = null): string
    {
        return $this->getValue('llms/description', $storeId);
    }

    /**
     * Returns the maximum number of products in llms.txt, the newest first.
     *
     * @param int|string|null $storeId
     *
     * @return int 0 for no products
     */
    public function getProductLimit(int|string|null $storeId = null): int
    {
        $value = $this->getValue('llms/product_limit', $storeId);

        if ($value === '') {
            return self::DEFAULT_PRODUCT_LIMIT;
        }

        return preg_match('/^\d+$/', $value) === 1 ? (int)$value : self::DEFAULT_PRODUCT_LIMIT;
    }

    /**
     * Returns the rule for a group of AI crawlers, one of the values of CrawlerRule.
     *
     * @param string $group one of the groups of Crawlers
     * @param int|string|null $storeId
     *
     * @return string
     */
    public function getCrawlerRule(string $group, int|string|null $storeId = null): string
    {
        $rule = $this->getValue('crawlers/' . $group, $storeId);

        return in_array($rule, [CrawlerRule::ALLOW, CrawlerRule::BLOCK], true) ? $rule : CrawlerRule::NOT_SET;
    }

    /**
     * Returns the further lines for robots.txt.
     *
     * @param int|string|null $storeId
     *
     * @return string
     */
    public function getCustomCrawlerRules(int|string|null $storeId = null): string
    {
        return $this->getValue('crawlers/custom', $storeId);
    }

    /**
     * Checks whether the Markdown versions of pages are served.
     *
     * @param int|string|null $storeId
     *
     * @return bool
     */
    public function isMarkdownEnabled(int|string|null $storeId = null): bool
    {
        return $this->isSetFlag('markdown/enable', $storeId);
    }

    /**
     * Returns the codes of the additional product attributes of the Markdown versions of products.
     *
     * The Markdown versions show them in addition to the attributes shown on the product page.
     *
     * @param int|string|null $storeId
     *
     * @return list<string>
     */
    public function getProductAttributes(int|string|null $storeId = null): array
    {
        $attributeCodes = explode(',', $this->getValue('markdown/attributes', $storeId));

        return array_values(array_filter(array_map('trim', $attributeCodes)));
    }

    /**
     * Checks whether changed pages are sent to IndexNow.
     *
     * @param int|string|null $storeId
     *
     * @return bool
     */
    public function isIndexNowEnabled(int|string|null $storeId = null): bool
    {
        return $this->isSetFlag('indexnow/enable', $storeId) && $this->getIndexNowKey($storeId) !== '';
    }

    /**
     * Returns the IndexNow key.
     *
     * @param int|string|null $storeId
     *
     * @return string an empty text if none is set
     */
    public function getIndexNowKey(int|string|null $storeId = null): string
    {
        return $this->getValue('indexnow/key', $storeId);
    }

    /**
     * Returns a setting of the module as trimmed text.
     *
     * @param string $path the path in the section of the module
     * @param int|string|null $storeId
     *
     * @return string an empty text if it is not set
     */
    private function getValue(string $path, int|string|null $storeId): string
    {
        $value = $this->scopeConfig->getValue(self::SECTION . '/' . $path, ScopeInterface::SCOPE_STORE, $storeId);

        return is_scalar($value) ? trim((string)$value) : '';
    }

    /**
     * Checks whether a setting of the module is enabled.
     *
     * @param string $path the path in the section of the module
     * @param int|string|null $storeId
     *
     * @return bool
     */
    private function isSetFlag(string $path, int|string|null $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(self::SECTION . '/' . $path, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
