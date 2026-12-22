<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenuApi\Api\Config\AddressCheckingInterface;

/**
 * The setting that switches the nightly address check, as a test sets it
 */
class AddressCheckingFake implements AddressCheckingInterface
{
    public function __construct(private readonly bool $on = true)
    {
    }

    public function checksAddresses(): bool
    {
        return $this->on;
    }
}
