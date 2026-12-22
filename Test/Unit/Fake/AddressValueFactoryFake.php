<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Check\Address\AddressAnswer;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressCheck;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressOutcome;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressValueFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Check\Address\CheckedTarget;
use Hryvinskyi\MegaMenu\Model\Check\Address\HopAnswer;

/**
 * Creates the values of the address check the way the generated factories do
 */
class AddressValueFactoryFake implements AddressValueFactoryInterface
{
    public function target(string $url, string $host, int $port, string $address): CheckedTarget
    {
        return new CheckedTarget($url, $host, $port, $address);
    }

    public function hopAnswer(int $status, string $location): HopAnswer
    {
        return new HopAnswer($status, $location);
    }

    public function answer(AddressOutcome $outcome, ?int $statusCode): AddressAnswer
    {
        return new AddressAnswer($outcome, $statusCode);
    }

    public function check(string $url, string $checkedAt, AddressOutcome $outcome, ?int $statusCode): AddressCheck
    {
        return new AddressCheck($url, $checkedAt, $outcome, $statusCode);
    }
}
