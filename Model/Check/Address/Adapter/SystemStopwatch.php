<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address\Adapter;

use Hryvinskyi\MegaMenu\Model\Check\Address\StopwatchInterface;

/**
 * The system's monotonic timer
 */
class SystemStopwatch implements StopwatchInterface
{
    /**
     * @inheritDoc
     */
    public function seconds(): float
    {
        return hrtime(true) / 1e9;
    }
}
