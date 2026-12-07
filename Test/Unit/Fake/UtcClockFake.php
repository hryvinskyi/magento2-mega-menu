<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\Clock\Api\UtcClockInterface;

/**
 * A clock that stands still at the instant it is given
 */
class UtcClockFake implements UtcClockInterface
{
    public function __construct(private readonly string $instant = '2026-12-04 10:00:00')
    {
    }

    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable($this->instant, new \DateTimeZone('UTC'));
    }
}
