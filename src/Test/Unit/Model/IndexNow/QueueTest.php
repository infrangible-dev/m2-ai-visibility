<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Test\Unit\Model\IndexNow;

use FeWeDev\Base\Variables;
use Infrangible\AiVisibility\Model\IndexNow\Queue;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests the entries that are queued again.
 */
class QueueTest extends TestCase
{
    /**
     * Entries that are not pending become pending again, without message and time of sending.
     */
    public function testQueuesTheEntriesAgain(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects($this->once())->method('update')->with(
            'infrangible_aivisibility_indexnow',
            ['status' => Queue::STATUS_PENDING, 'message' => null, 'sent_at' => null],
            ['entry_id IN (?)' => [3, 5], 'status <> ?' => Queue::STATUS_PENDING]
        )->willReturn(2);

        $resourceConnection = $this->createStub(ResourceConnection::class);
        $resourceConnection->method('getConnection')->willReturn($connection);
        $resourceConnection->method('getTableName')->willReturnArgument(0);

        $queue = new Queue($resourceConnection, new Variables());

        $this->assertSame(2, $queue->requeue([3, 5]));
    }

    /**
     * Nothing is changed without entries.
     */
    public function testQueuesNothingWithoutEntries(): void
    {
        $resourceConnection = $this->createMock(ResourceConnection::class);
        $resourceConnection->expects($this->never())->method('getConnection');

        $queue = new Queue($resourceConnection, new Variables());

        $this->assertSame(0, $queue->requeue([]));
    }
}
