<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model\IndexNow;

use FeWeDev\Base\Variables;
use Magento\Framework\App\ResourceConnection;

/**
 * The changed products, categories and CMS pages whose URLs are sent to IndexNow.
 *
 * Entries are pending until the cron job sent them; sent, failed and skipped entries are kept for some days.
 */
class Queue
{
    /** The table of the queue. */
    public const TABLE = 'infrangible_aivisibility_indexnow';

    /** Products. */
    public const ENTITY_PRODUCT = 'product';

    /** Categories. */
    public const ENTITY_CATEGORY = 'category';

    /** CMS pages. */
    public const ENTITY_CMS_PAGE = 'cms-page';

    /** Not sent yet. */
    public const STATUS_PENDING = 'pending';

    /** Accepted by IndexNow. */
    public const STATUS_SENT = 'sent';

    /** Rejected by IndexNow or not reachable. */
    public const STATUS_FAILED = 'failed';

    /** Without URL in a store with IndexNow, for example disabled products. */
    public const STATUS_SKIPPED = 'skipped';

    /**
     * @param ResourceConnection $resourceConnection
     * @param Variables $variables
     */
    public function __construct(
        protected ResourceConnection $resourceConnection,
        protected Variables $variables
    ) {
    }

    /**
     * Adds a changed entity, unless it is pending already.
     *
     * @param string $entityType the entity type of the URL rewrites: product, category or cms-page
     * @param int $entityId
     *
     * @return void
     */
    public function add(string $entityType, int $entityId): void
    {
        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName(self::TABLE);

        $pending = $connection->fetchCol(
            $connection->select()->from($table, ['entry_id'])->where('status = ?', self::STATUS_PENDING)->where(
                'entity_type = ?',
                $entityType
            )->where('entity_id = ?', $entityId)->limit(1)
        );

        if (count($pending) === 0) {
            $connection->insert($table, ['entity_type' => $entityType, 'entity_id' => $entityId]);
        }
    }

    /**
     * Returns the pending entries, the oldest first.
     *
     * @param int $limit
     *
     * @return list<array{entry_id: int, entity_type: string, entity_id: int}>
     */
    public function getPending(int $limit): array
    {
        $connection = $this->resourceConnection->getConnection();

        $rows = $connection->fetchAll(
            $connection->select()->from(
                $this->resourceConnection->getTableName(self::TABLE),
                ['entry_id', 'entity_type', 'entity_id']
            )->where('status = ?', self::STATUS_PENDING)->order('entry_id ASC')->limit($limit)
        );

        $entries = [];

        foreach ($rows as $row) {
            if (is_array($row)) {
                $entries[] = [
                    'entry_id'    => $this->variables->intValue($row[ 'entry_id' ] ?? 0),
                    'entity_type' => $this->variables->stringValueOrDefault($row[ 'entity_type' ] ?? null),
                    'entity_id'   => $this->variables->intValue($row[ 'entity_id' ] ?? 0)
                ];
            }
        }

        return $entries;
    }

    /**
     * Sets the status of the entries.
     *
     * @param list<int> $entryIds
     * @param string $status
     * @param string $message
     *
     * @return void
     */
    public function setStatus(array $entryIds, string $status, string $message = ''): void
    {
        if (count($entryIds) === 0) {
            return;
        }

        $connection = $this->resourceConnection->getConnection();

        $connection->update(
            $this->resourceConnection->getTableName(self::TABLE),
            [
                'status'  => $status,
                'message' => $message !== '' ? mb_substr($message, 0, 1000) : null,
                'sent_at' => gmdate('Y-m-d H:i:s')
            ],
            ['entry_id IN (?)' => $entryIds]
        );
    }

    /**
     * Queues the entries again: they are sent with the next run of the cron job.
     *
     * @param list<int> $entryIds
     *
     * @return int the number of entries that were not pending
     */
    public function requeue(array $entryIds): int
    {
        if (count($entryIds) === 0) {
            return 0;
        }

        $connection = $this->resourceConnection->getConnection();

        return $connection->update(
            $this->resourceConnection->getTableName(self::TABLE),
            ['status' => self::STATUS_PENDING, 'message' => null, 'sent_at' => null],
            ['entry_id IN (?)' => $entryIds, 'status <> ?' => self::STATUS_PENDING]
        );
    }

    /**
     * Deletes the entries that are not pending and older than the number of days.
     *
     * @param int $days
     *
     * @return void
     */
    public function cleanUp(int $days): void
    {
        $connection = $this->resourceConnection->getConnection();

        $connection->delete(
            $this->resourceConnection->getTableName(self::TABLE),
            [
                'status <> ?'    => self::STATUS_PENDING,
                'created_at < ?' => gmdate('Y-m-d H:i:s', time() - $days * 86400)
            ]
        );
    }
}
