<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check;

/**
 * Tells the addresses a host name has
 */
interface HostResolverInterface
{
    /**
     * Get the IPv4 and IPv6 addresses of a host name
     *
     * @param string $host A name in its ASCII form
     * @return list<string> Empty when the name has none, or the name service did not answer
     */
    public function addressesOf(string $host): array;
}
