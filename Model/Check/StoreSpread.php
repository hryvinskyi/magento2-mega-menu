<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check;

/**
 * The store views a finding is told for: one finding for all of them when the fault is in every store view checked,
 * and one for each otherwise
 */
class StoreSpread
{
    /**
     * The store view of each finding to tell
     *
     * @param list<int> $found The store views the fault is found in
     * @param list<int> $checked The store views checked
     * @return list<int|null> [null] for all of them; empty when the fault is in none
     */
    public function of(array $found, array $checked): array
    {
        $found = array_values(array_unique($found));
        sort($found);
        if ($found === []) {
            return [];
        }

        return array_diff($checked, $found) === [] ? [null] : $found;
    }
}
