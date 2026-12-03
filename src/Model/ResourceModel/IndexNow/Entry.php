<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model\ResourceModel\IndexNow;

use Infrangible\AiVisibility\Model\IndexNow\Queue;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * The table of the IndexNow queue.
 */
class Entry extends AbstractDb
{
    /**
     * Initializes the table and its primary key.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(Queue::TABLE, 'entry_id');
    }
}
