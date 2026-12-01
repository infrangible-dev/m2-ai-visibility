<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Test\Unit\Model\IndexNow;

use Infrangible\AiVisibility\Model\IndexNow\Client;
use Infrangible\AiVisibility\Model\IndexNow\Queue;
use Infrangible\AiVisibility\Model\IndexNow\Submitter;
use Infrangible\AiVisibility\Model\IndexNow\UrlResolver;
use Infrangible\AiVisibility\Test\Unit\ConfigTestCase;
use Psr\Log\NullLogger;

/**
 * Tests sending the changed pages to IndexNow.
 */
class SubmitterTest extends ConfigTestCase
{
    /**
     * The URLs are sent per host with its key, the entries get the result, entries without URL are skipped.
     */
    public function testSendsTheUrlsPerHost(): void
    {
        $statuses = [];
        $requests = [];

        $queue = $this->createStub(Queue::class);
        $queue->method('getPending')->willReturn(
            [
                ['entry_id' => 1, 'entity_type' => 'product', 'entity_id' => 5],
                ['entry_id' => 2, 'entity_type' => 'category', 'entity_id' => 3],
                ['entry_id' => 3, 'entity_type' => 'product', 'entity_id' => 9]
            ]
        );
        $queue->method('setStatus')->willReturnCallback(
            function (array $entryIds, string $status, string $message = '') use (&$statuses): void {
                foreach ($entryIds as $entryId) {
                    $statuses[ $entryId ] = [$status, $message];
                }
            }
        );

        $urlResolver = $this->createStub(UrlResolver::class);
        $urlResolver->method('getUrls')->willReturnCallback(
            fn(string $entityType, int $entityId): array => match ($entityType . $entityId) {
                'product5' => [1 => 'https://shop.test/bag.html', 2 => 'https://shop.example/bag.html'],
                'category3' => [1 => 'https://shop.test/bags.html'],
                default => []
            }
        );

        $client = $this->createStub(Client::class);
        $client->method('submit')->willReturnCallback(
            function (string $host, string $key, string $keyLocation, array $urls) use (&$requests): array {
                $requests[] = [$host, $key, $keyLocation, $urls];

                return $host === 'shop.test' ? [true, '200'] : [false, '403 key not valid'];
            }
        );

        $submitter = new Submitter(
            $queue,
            $urlResolver,
            $client,
            $this->createConfig([], [1 => ['indexnow/key' => 'key1test'], 2 => ['indexnow/key' => 'key2test']]),
            new NullLogger()
        );

        $submitter->submit();

        $this->assertSame(
            [
                [
                    'shop.test',
                    'key1test',
                    'https://shop.test/key1test.txt',
                    ['https://shop.test/bag.html', 'https://shop.test/bags.html']
                ],
                ['shop.example', 'key2test', 'https://shop.example/key2test.txt', ['https://shop.example/bag.html']]
            ],
            $requests
        );
        $this->assertSame(
            [
                3 => [Queue::STATUS_SKIPPED, 'No URL in a store with IndexNow'],
                // one of the hosts of the product failed
                1 => [Queue::STATUS_FAILED, '403 key not valid'],
                2 => [Queue::STATUS_SENT, '200']
            ],
            $statuses
        );
    }
}
