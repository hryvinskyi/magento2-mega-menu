<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

/** A skipped minute runs on the next tick. A repeated hour still belongs to the same day. */
class AddressSchedule
{
    /**
     * Decide in local wall time, including the first minute of the requested window.
     *
     * @param \DateTimeImmutable $now
     * @param string $start
     * @param string|null $lastDay
     * @return bool
     */
    public function due(\DateTimeImmutable $now, string $start, ?string $lastDay): bool
    {
        return preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/', $start) === 1
            && $now->format('H:i') >= $start
            && ($lastDay === null || $lastDay < $now->format('Y-m-d'));
    }
}
