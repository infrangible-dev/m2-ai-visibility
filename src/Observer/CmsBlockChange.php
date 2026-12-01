<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Observer;

use Infrangible\AiVisibility\Model\LlmsTxt;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Cleans llms.txt from the cache when a CMS block is saved or deleted: categories show the content of their block.
 */
class CmsBlockChange implements ObserverInterface
{
    /**
     * @param CacheInterface $cache
     */
    public function __construct(protected CacheInterface $cache)
    {
    }

    /**
     * Cleans the cache.
     *
     * @param Observer $observer
     *
     * @return void
     * @noinspection PhpUnusedParameterInspection
     */
    public function execute(Observer $observer): void
    {
        $this->cache->clean([LlmsTxt::CACHE_TAG]);
    }
}
