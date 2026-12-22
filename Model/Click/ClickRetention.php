<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

class ClickRetention
{
    /**
     * Subtract whole months, clamping the day to the end of the target month.
     *
     * @param \DateTimeImmutable $today
     * @param int $months
     * @return string|null
     */
    public function keepFrom(\DateTimeImmutable $today, int $months): ?string
    {
        if ($months <= 0) {
            return null;
        }
        $first = $today->modify('first day of this month')->modify("-$months months");
        $day = min((int)$today->format('j'), (int)$first->format('t'));

        return sprintf('%s-%02d', $first->format('Y-m'), $day);
    }
}
