<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

/**
 * Creates the values of the address check
 */
interface AddressValueFactoryInterface
{
    /**
     * An address the server may request, and the network address to connect to
     *
     * @param string $url
     * @param string $host
     * @param int $port
     * @param string $address
     * @return CheckedTarget
     */
    public function target(string $url, string $host, int $port, string $address): CheckedTarget;

    /**
     * What one request answered
     *
     * @param int $status 0 when no answer came
     * @param string $location empty when the answer names none
     * @return HopAnswer
     */
    public function hopAnswer(int $status, string $location): HopAnswer;

    /**
     * What came of requesting an address
     *
     * @param AddressOutcome $outcome
     * @param int|null $statusCode
     * @return AddressAnswer
     */
    public function answer(AddressOutcome $outcome, ?int $statusCode): AddressAnswer;

    /**
     * The last check of an address
     *
     * @param string $url
     * @param string $checkedAt UTC, `Y-m-d H:i:s`
     * @param AddressOutcome $outcome
     * @param int|null $statusCode
     * @return AddressCheck
     */
    public function check(string $url, string $checkedAt, AddressOutcome $outcome, ?int $statusCode): AddressCheck;
}
