<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

/**
 * Sends one request to an address that was checked, and follows no redirect
 *
 * The request connects to the network address the check found and to no other, speaks only http and https, goes
 * through no proxy, reads at most a small part of a body, and ends when its time is over.
 */
interface HopClientInterface
{
    public const METHOD_HEAD = 'HEAD';
    public const METHOD_GET = 'GET';

    /**
     * Request an address
     *
     * @param string $method One of the METHOD_* constants
     * @param CheckedTarget $target
     * @param float $seconds How long the request may take, connecting included
     * @return HopAnswer Status 0 when no answer came in time
     */
    public function request(string $method, CheckedTarget $target, float $seconds): HopAnswer;
}
