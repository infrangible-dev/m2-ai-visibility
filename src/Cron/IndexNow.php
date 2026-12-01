<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Cron;

use Infrangible\AiVisibility\Model\IndexNow\Queue;
use Infrangible\AiVisibility\Model\IndexNow\Submitter;

/**
 * Sends the changed pages to IndexNow and deletes old entries of the queue.
 */
class IndexNow
{
    /** The number of days that sent, failed and skipped entries are kept. */
    public const RETENTION_DAYS = 30;

    /**
     * @param Submitter $submitter
     * @param Queue $queue
     */
    public function __construct(protected Submitter $submitter, protected Queue $queue)
    {
    }

    /**
     * Runs the job.
     *
     * @return void
     */
    public function execute(): void
    {
        $this->submitter->submit();
        $this->queue->cleanUp(self::RETENTION_DAYS);
    }
}
