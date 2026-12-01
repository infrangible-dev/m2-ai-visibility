<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model\IndexNow;

use Exception;
use Magento\Framework\HTTP\Client\CurlFactory;

/**
 * Sends URLs to IndexNow (https://www.indexnow.org), which shares them with Bing, Yandex, Seznam, Naver and others.
 */
class Client
{
    /** The endpoint of IndexNow that shares the URLs with all engines. */
    public const ENDPOINT = 'https://api.indexnow.org/indexnow';

    /** The maximum number of URLs per request. */
    public const MAX_URLS = 10000;

    /** The timeout of a request in seconds. */
    private const TIMEOUT = 30;

    /**
     * @param CurlFactory $curlFactory
     */
    public function __construct(protected CurlFactory $curlFactory)
    {
    }

    /**
     * Sends the URLs of a host.
     *
     * @param string $host for example www.example.com
     * @param string $key the key of the host
     * @param string $keyLocation the URL of the key file
     * @param list<string> $urls at most MAX_URLS URLs of the host
     *
     * @return array{bool, string} whether IndexNow accepted the URLs, and the status code with the answer
     */
    public function submit(string $host, string $key, string $keyLocation, array $urls): array
    {
        $body = json_encode(
            ['host' => $host, 'key' => $key, 'keyLocation' => $keyLocation, 'urlList' => $urls],
            JSON_UNESCAPED_SLASHES
        );

        if ($body === false) {
            return [false, json_last_error_msg()];
        }

        $curl = $this->curlFactory->create();

        $curl->setTimeout(self::TIMEOUT);
        $curl->addHeader('Content-Type', 'application/json; charset=utf-8');

        try {
            $curl->post(self::ENDPOINT, $body);
        } catch (Exception $exception) {
            return [false, $exception->getMessage()];
        }

        $status = $curl->getStatus();
        $answer = trim($curl->getBody());

        // 200: accepted, 202: accepted, the key is checked later
        return [in_array($status, [200, 202], true), trim($status . ' ' . $answer)];
    }
}
