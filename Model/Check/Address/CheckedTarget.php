<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

/**
 * An address the server may request, with the network address its host was checked at
 *
 * The request connects to that network address and no other, so a name service that answers differently a moment
 * later cannot lead it anywhere the check did not see.
 */
class CheckedTarget
{
    /**
     * @param string $url The address to request: its host in ASCII, without credentials or fragment
     * @param string $host The host, in ASCII, without brackets
     * @param int $port
     * @param string $address The IPv4 or IPv6 address to connect to
     */
    public function __construct(
        private readonly string $url,
        private readonly string $host,
        private readonly int $port,
        private readonly string $address
    ) {
    }

    /**
     * Get the address to request
     *
     * @return string
     */
    public function getUrl(): string
    {
        return $this->url;
    }

    /**
     * Get the host the address names
     *
     * @return string
     */
    public function getHost(): string
    {
        return $this->host;
    }

    /**
     * Get the port the request goes to
     *
     * @return int
     */
    public function getPort(): int
    {
        return $this->port;
    }

    /**
     * Get the network address the request connects to
     *
     * @return string
     */
    public function getAddress(): string
    {
        return $this->address;
    }
}
