<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Controller\IndexNow;

use Infrangible\AiVisibility\Model\Config;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Exception\NotFoundException;

/**
 * Shows the key file of IndexNow, with which IndexNow verifies that the URLs come from the owner of the host.
 */
class Key implements HttpGetActionInterface
{
    /**
     * @param RawFactory $rawFactory
     * @param Config $config
     */
    public function __construct(protected RawFactory $rawFactory, protected Config $config)
    {
    }

    /**
     * Returns the key as plain text.
     *
     * @return Raw
     * @throws NotFoundException if IndexNow is disabled
     */
    public function execute(): Raw
    {
        if (! $this->config->isIndexNowEnabled()) {
            throw new NotFoundException(__('Page not found.'));
        }

        $result = $this->rawFactory->create();

        $result->setHeader('Content-Type', 'text/plain; charset=UTF-8', true);
        $result->setContents($this->config->getIndexNowKey());

        return $result;
    }
}
