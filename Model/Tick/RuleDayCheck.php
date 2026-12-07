<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tick;

use Hryvinskyi\MegaMenu\Model\Cache\CachePurgerInterface;
use Hryvinskyi\MegaMenu\Model\Rule\RuleDateReached;
use Hryvinskyi\MegaMenu\Model\Written\CheckedDaysInterface;
use Hryvinskyi\MegaMenu\Model\Written\DueWrittenMenusInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;

/**
 * Checks the written menus whose display rules name days against their store view's day today
 *
 * A cached page holds the parts of a menu that its visit's day showed. When a day a rule names was reached since the
 * last check, the menu's bar and submenus are purged so the pages are made again for the new day; the written menu
 * itself does not change, as rules are answered for each visit. A menu never checked counts as checked the day
 * before. The day each menu was checked on is recorded only after the purge: a purge that fails leaves the menus
 * unchecked and the next pass tries again, while a recording that fails after a purge only repeats the purge.
 *
 * @phpstan-import-type DueRow from DueWrittenMenusInterface
 */
class RuleDayCheck
{
    /**
     * @param CheckedDaysInterface $store
     * @param CachePurgerInterface $purger
     * @param MenuCacheTagsInterface $tags
     * @param RuleDateReached $reached
     */
    public function __construct(
        private readonly CheckedDaysInterface $store,
        private readonly CachePurgerInterface $purger,
        private readonly MenuCacheTagsInterface $tags,
        private readonly RuleDateReached $reached
    ) {
    }

    /**
     * Check the written menus that are due: purge at once the tags of those whose day came, then record the day
     *
     * @param list<DueRow> $rows
     * @param array<int,string> $today Store view → its day today, `Y-m-d`
     * @return void
     */
    public function check(array $rows, array $today): void
    {
        $tags = [];
        $checked = [];
        foreach ($rows as $row) {
            $day = $today[$row['storeId']] ?? null;
            if ($row['ruleDates'] === [] || $day === null || $row['checkedOn'] === $day) {
                continue;
            }
            if ($this->reached->since($row['ruleDates'], $row['checkedOn'], $day)) {
                $tags[] = $this->tags->ofMenu($row['menuId']);
                $tags[] = $this->tags->ofSubmenus($row['menuId']);
            }
            $checked[] = [$row['menuId'], $row['storeId'], $day];
        }
        $this->purger->purge(array_values(array_unique($tags)));
        foreach ($checked as [$menuId, $storeId, $day]) {
            $this->store->markChecked($menuId, $storeId, $day);
        }
    }
}
