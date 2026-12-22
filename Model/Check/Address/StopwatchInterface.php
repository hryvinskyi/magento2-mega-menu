<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

/**
 * Measures time that passes, unmoved by changes of the clock
 */
interface StopwatchInterface
{
    /**
     * Get the seconds since a fixed moment in the past; only the difference of two readings means anything
     *
     * @return float
     */
    public function seconds(): float;
}
