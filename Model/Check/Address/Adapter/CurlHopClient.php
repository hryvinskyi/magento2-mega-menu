<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address\Adapter;

use Hryvinskyi\MegaMenu\Model\Check\Address\AddressValueFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Check\Address\CheckedTarget;
use Hryvinskyi\MegaMenu\Model\Check\Address\HopAnswer;
use Hryvinskyi\MegaMenu\Model\Check\Address\HopClientInterface;

/**
 * Sends one request through curl, with a handle of its own for each request
 *
 * - The host is pinned to the checked network address (`CURLOPT_RESOLVE`), so curl never asks the name service;
 * - only http and https are spoken, and no redirect is followed;
 * - no proxy is used, whatever the environment names, since a proxy would resolve the host itself;
 * - a body is read up to 64 KB, then the transfer stops; the status already received stands;
 * - the request ends when its time is over, connecting taking at most three seconds of it;
 * - the User-Agent names no shop and no software of the shop.
 *
 * A request that ends with no status, for any reason, has no answer.
 */
class CurlHopClient implements HopClientInterface
{
    private const BODY_LIMIT = 65536;
    private const CONNECT_MILLISECONDS = 3000;
    private const USER_AGENT = 'Mozilla/5.0 (compatible; link check)';
    private const LOCATION = '~^location:\s*(\S.*)$~i';

    /**
     * @param AddressValueFactoryInterface $values
     */
    public function __construct(private readonly AddressValueFactoryInterface $values)
    {
    }

    /**
     * @inheritDoc
     */
    public function request(string $method, CheckedTarget $target, float $seconds): HopAnswer
    {
        $url = $target->getUrl();
        if ($url === '') {
            return $this->values->hopAnswer(0, '');
        }
        $handle = curl_init();
        if ($handle === false) {
            return $this->values->hopAnswer(0, '');
        }
        $location = '';
        $received = 0;
        $milliseconds = max(1, (int)ceil($seconds * 1000));
        curl_setopt_array($handle, [
            CURLOPT_URL => $url,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => '',
            CURLOPT_RESOLVE => $this->pinned($target),
            CURLOPT_NOBODY => $method === self::METHOD_HEAD,
            CURLOPT_TIMEOUT_MS => $milliseconds,
            CURLOPT_CONNECTTIMEOUT_MS => min(self::CONNECT_MILLISECONDS, $milliseconds),
            CURLOPT_NOSIGNAL => true,
            CURLOPT_USERAGENT => self::USER_AGENT,
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$location): int {
                if (preg_match(self::LOCATION, rtrim($line, "\r\n"), $found) === 1) {
                    $location = trim($found[1]);
                }

                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$received): int {
                $received += strlen($chunk);

                return $received > self::BODY_LIMIT ? 0 : strlen($chunk);
            },
        ]);
        curl_exec($handle);
        return $this->values->hopAnswer(curl_getinfo($handle, CURLINFO_RESPONSE_CODE), $location);
    }

    /**
     * The entry that makes curl connect to the checked address; none for a host that is an address itself
     *
     * @param CheckedTarget $target
     * @return list<string>
     */
    private function pinned(CheckedTarget $target): array
    {
        if (filter_var($target->getHost(), FILTER_VALIDATE_IP) !== false) {
            return [];
        }
        $address = $target->getAddress();

        return [sprintf(
            '%s:%d:%s',
            $target->getHost(),
            $target->getPort(),
            str_contains($address, ':') ? '[' . $address . ']' : $address
        )];
    }
}
