<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Controller\Adminhtml\IndexNow\Entry;

use FeWeDev\Base\Variables;
use Infrangible\AiVisibility\Model\IndexNow\Queue;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;

/**
 * Queues the selected entries of the IndexNow queue again, so that the cron job sends them with its next run.
 */
class MassRequeue extends Action implements HttpPostActionInterface
{
    /** The ACL resource of the IndexNow queue. */
    public const ADMIN_RESOURCE = 'Infrangible_AiVisibility::indexnow_queue';

    /**
     * @param Context $context
     * @param Queue $queue
     * @param Variables $variables
     */
    public function __construct(Context $context, protected Queue $queue, protected Variables $variables)
    {
        parent::__construct($context);
    }

    /**
     * Sets the selected entries to pending.
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        $ids = $this->getRequest()->getParam('entry_id');

        if (is_string($ids) && $ids !== '') {
            $ids = explode(',', $ids);
        }

        if (is_array($ids) && count($ids) > 0) {
            $entryIds = array_values(array_unique(array_map($this->variables->intValue(...), $ids)));

            $this->messageManager->addSuccessMessage(
                __('Entries sent again with the next run of the cron job: %1', $this->queue->requeue($entryIds))
                    ->render()
            );
        } else {
            $this->messageManager->addErrorMessage(__('Please select at least one item.')->render());
        }

        $redirect = $this->resultRedirectFactory->create();
        $redirect->setPath('*/*/index');

        return $redirect;
    }
}
