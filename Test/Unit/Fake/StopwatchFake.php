<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Check\Address\StopwatchInterface;

/**
 * A stopwatch that moves only when a test moves it
 */
class StopwatchFake implements StopwatchInterface
{
    public function __construct(private float $seconds = 100.0)
    {
    }

    public function seconds(): float
    {
        return $this->seconds;
    }

    public function advance(float $seconds): void
    {
        $this->seconds += $seconds;
    }
}
