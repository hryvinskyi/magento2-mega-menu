<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

/**
 * Writes where a menu of the shop is placed; the write records who placed it and when, in UTC
 */
interface MenuPlacingInterface
{
    /**
     * Change where a menu is placed and the store views it serves, all or nothing
     *
     * @param int $menuId
     * @param string $place
     * @param list<int> $storeIds Every store view the menu serves afterwards
     * @param string $actor
     * @return void
     */
    public function place(int $menuId, string $place, array $storeIds, string $actor): void;
}
