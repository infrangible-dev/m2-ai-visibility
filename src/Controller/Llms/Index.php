<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Controller\Llms;

use Infrangible\AiVisibility\Model\Config;
use Infrangible\AiVisibility\Model\LlmsTxt;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NotFoundException;

/**
 * Shows /llms.txt or /llms-full.txt (parameter "full").
 */
class Index implements HttpGetActionInterface
{
    /**
     * @param RequestInterface $request
     * @param RawFactory $rawFactory
     * @param Config $config
     * @param LlmsTxt $llmsTxt
     */
    public function __construct(
        protected RequestInterface $request,
        protected RawFactory $rawFactory,
        protected Config $config,
        protected LlmsTxt $llmsTxt
    ) {
    }

    /**
     * Returns the file as plain text in Markdown.
     *
     * @return Raw
     * @throws NotFoundException if the file is disabled
     * @throws LocalizedException
     */
    public function execute(): Raw
    {
        $full = $this->request->getParam('full') === '1';

        if ($full ? ! $this->config->isLlmsFullTxtEnabled() : ! $this->config->isLlmsTxtEnabled()) {
            throw new NotFoundException(__('Page not found.'));
        }

        $result = $this->rawFactory->create();

        $result->setHeader('Content-Type', 'text/plain; charset=UTF-8', true);
        $result->setContents($this->llmsTxt->get($full));

        return $result;
    }
}
