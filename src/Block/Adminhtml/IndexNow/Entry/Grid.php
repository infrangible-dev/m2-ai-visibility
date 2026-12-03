<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Block\Adminhtml\IndexNow\Entry;

use Exception;
use Infrangible\AiVisibility\Block\Adminhtml\IndexNow\Entry\Grid\Page;
use Infrangible\AiVisibility\Model\Config\Source\IndexNowEntityType;
use Infrangible\AiVisibility\Model\Config\Source\IndexNowStatus;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\FileSystemException;

/**
 * The entries of the IndexNow queue.
 */
class Grid extends \Infrangible\BackendWidget\Block\Grid
{
    /**
     * Sorts the newest entries first.
     *
     * @return void
     * @throws FileSystemException
     */
    public function _construct(): void
    {
        parent::_construct();

        $this->setDefaultSort('entry_id');
        $this->setDefaultDir('DESC');
    }

    /**
     * Shows all entries.
     *
     * @param AbstractDb $collection
     *
     * @return void
     */
    // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock -- all entries
    protected function prepareCollection(AbstractDb $collection): void
    {
    }

    /**
     * Adds the columns and the mass action that queues the entries again.
     *
     * @return void
     * @throws Exception
     */
    protected function prepareFields(): void
    {
        $this->addNumberColumn('entry_id', __('ID')->render());
        $this->addOptionsClassCallbackColumn(
            'entity_type',
            __('Type')->render(),
            IndexNowEntityType::class,
            'toArray'
        );
        $this->addNumberColumn('entity_id', __('Entity ID')->render());
        $this->addTextColumnWithRenderer('page', __('Page')->render(), Page::class);
        $this->addOptionsClassCallbackColumn('status', __('Status')->render(), IndexNowStatus::class, 'toArray');
        $this->addTextColumn('message', __('Message')->render());
        $this->addDatetimeColumn('created_at', __('Created At')->render());
        $this->addDatetimeColumn('sent_at', __('Sent At')->render());

        $this->addMassAction('requeue', __('Send Again')->render(), '*/*/massRequeue');
    }

    /**
     * Returns the columns that are hidden by default: none.
     *
     * @return string[]
     */
    protected function getHiddenFieldNames(): array
    {
        return [];
    }
}
