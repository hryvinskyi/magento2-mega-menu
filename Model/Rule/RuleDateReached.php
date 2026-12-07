<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Rule;

/**
 * Whether a day a menu's display rules name was reached since the menu was last checked
 *
 * A day counts when it lies after the day of the last check and not after today. A menu never checked counts as
 * checked the day before: pages cached in the last moments of the day it was written on hold that day's answer, so a
 * rule that names today purges them once. The cost is one purge too many when a menu is published with a rule that
 * names the very day of the publish.
 */
class RuleDateReached
{
    /**
     * Whether one of the days lies after the last check and not after today
     *
     * @param list<string> $ruleDates `Y-m-d`
     * @param string|null $lastChecked `Y-m-d`; null when never checked, which counts as the day before today
     * @param string $today `Y-m-d`
     * @return bool
     */
    public function since(array $ruleDates, ?string $lastChecked, string $today): bool
    {
        if ($lastChecked === null) {
            return in_array($today, $ruleDates, true);
        }
        foreach ($ruleDates as $day) {
            if ($day > $lastChecked && $day <= $today) {
                return true;
            }
        }

        return false;
    }
}
