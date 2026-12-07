<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\Clock\Api\StoreClocksInterface;
use Psr\Clock\ClockInterface;

/**
 * The clock of store view 1 stands still at an instant a test chooses, in the timezone that instant carries; no
 * other store view has a clock
 */
class StoreClocksFake implements StoreClocksInterface, ClockInterface
{
    public function __construct(private readonly \DateTimeImmutable $now)
    {
    }

    public function forStore(int $storeId): ClockInterface
    {
        if ($storeId !== WriteFixture::STORE) {
            throw new \LogicException(sprintf('Store view %d has no clock in this test.', $storeId));
        }

        return $this;
    }

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }
}
