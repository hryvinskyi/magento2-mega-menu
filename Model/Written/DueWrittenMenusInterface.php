<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

/**
 * The written menus the scheduled pass has work for
 *
 * @phpstan-type DueRow array{menuId: int, storeId: int, switchDue: bool, ruleDates: list<string>,
 *     checkedOn: string|null}
 */
interface DueWrittenMenusInterface
{
    /**
     * Get the written menus the scheduled pass has work for
     *
     * A written menu is due when its next change has come, or when its display rules name days and it was never
     * checked, or last checked before its store view's day today.
     *
     * @param string $now UTC `Y-m-d H:i:s`
     * @param array<int,string> $today Store view → its day today, `Y-m-d`
     * @return list<DueRow> `switchDue` tells whether the next change has come; `ruleDates` are the days its display
     *         rules name and `checkedOn` the day last checked, null when never
     */
    public function due(string $now, array $today): array;
}
