<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model\IndexNow;

use Infrangible\AiVisibility\Model\Config;
use Psr\Log\LoggerInterface;

/**
 * Sends the URLs of the pending entries to IndexNow, grouped by host, and keeps the result in the entries.
 */
class Submitter
{
    /** The maximum number of entries per run. */
    public const BATCH_SIZE = 1000;

    /**
     * @param Queue $queue
     * @param UrlResolver $urlResolver
     * @param Client $client
     * @param Config $config
     * @param LoggerInterface $logger
     */
    public function __construct(
        protected Queue $queue,
        protected UrlResolver $urlResolver,
        protected Client $client,
        protected Config $config,
        protected LoggerInterface $logger
    ) {
    }

    /**
     * Sends the pending entries.
     *
     * @return void
     */
    public function submit(): void
    {
        $entries = $this->queue->getPending(self::BATCH_SIZE);

        // the URLs and entries by host and key
        $requests = [];
        $skippedEntryIds = [];

        foreach ($entries as $entry) {
            $urls = $this->urlResolver->getUrls($entry[ 'entity_type' ], $entry[ 'entity_id' ]);

            if (count($urls) === 0) {
                $skippedEntryIds[] = $entry[ 'entry_id' ];
                continue;
            }

            foreach ($urls as $storeId => $url) {
                if (preg_match('#^(https?)://([^/:?\#]+)#i', $url, $matches) !== 1) {
                    continue;
                }

                [, $scheme, $host] = $matches;
                $key = $this->config->getIndexNowKey($storeId);
                $requestKey = $host . ' ' . $key;

                $requests[ $requestKey ][ 'host' ] = $host;
                $requests[ $requestKey ][ 'key' ] = $key;
                $requests[ $requestKey ][ 'keyLocation' ] =
                    sprintf('%s://%s/%s.txt', strtolower($scheme), $host, $key);
                $requests[ $requestKey ][ 'urls' ][ $url ] = $url;
                $requests[ $requestKey ][ 'entryIds' ][ $entry[ 'entry_id' ] ] = $entry[ 'entry_id' ];
            }
        }

        $this->queue->setStatus($skippedEntryIds, Queue::STATUS_SKIPPED, 'No URL in a store with IndexNow');

        // an entry with URLs of several hosts is failed if one host failed
        $results = [];

        foreach ($requests as $request) {
            foreach (array_chunk(array_values($request[ 'urls' ]), Client::MAX_URLS) as $urls) {
                [$accepted, $answer] =
                    $this->client->submit($request[ 'host' ], $request[ 'key' ], $request[ 'keyLocation' ], $urls);

                $this->logger->info(
                    sprintf('IndexNow: %d URL(s) of %s: %s', count($urls), $request[ 'host' ], $answer)
                );

                foreach ($request[ 'entryIds' ] as $entryId) {
                    if (! isset($results[ $entryId ]) || $results[ $entryId ][ 0 ]) {
                        $results[ $entryId ] = [$accepted, $answer];
                    }
                }
            }
        }

        foreach ($results as $entryId => [$accepted, $answer]) {
            $this->queue->setStatus(
                [$entryId],
                $accepted ? Queue::STATUS_SENT : Queue::STATUS_FAILED,
                $answer
            );
        }
    }
}
