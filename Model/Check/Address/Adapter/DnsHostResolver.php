<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address\Adapter;

use Hryvinskyi\MegaMenu\Model\Check\HostResolverInterface;

/**
 * Asks the name service for the A and AAAA records of a name
 *
 * A query that fails gives no addresses; the policy refuses a host with none, and the request connects only to an
 * address that was answered and checked, so an address a failed query would have named is never reached.
 */
class DnsHostResolver implements HostResolverInterface
{
    private const RECORDS = [DNS_A => 'ip', DNS_AAAA => 'ipv6'];

    /**
     * @inheritDoc
     */
    public function addressesOf(string $host): array
    {
        $addresses = [];
        foreach (self::RECORDS as $type => $field) {
            foreach ($this->records($host, $type) as $record) {
                $address = is_array($record) ? ($record[$field] ?? null) : null;
                if (is_string($address)) {
                    $addresses[$address] = true;
                }
            }
        }

        return array_keys($addresses);
    }

    /**
     * The records of one type a name has
     *
     * @param string $host
     * @param int $type
     * @return array<mixed>
     */
    private function records(string $host, int $type): array
    {
        try {
            $records = dns_get_record($host, $type);
        } catch (\Throwable) {
            $records = false;
        }

        return is_array($records) ? $records : [];
    }
}
