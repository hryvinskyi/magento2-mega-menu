<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

/**
 * Writes the header slots: which menu the header of a store view shows, one menu per store view
 *
 * The use cases that place, publish and delete menus decide which slots change; this only writes them.
 */
interface HeaderSlotsInterface
{
    /**
     * Give a menu the header of store views; a store view whose header another menu shows now shows this one
     *
     * @param int $menuId
     * @param list<int> $storeIds
     * @return list<int> The store views whose header did not show this menu before, in ascending order
     */
    public function assign(int $menuId, array $storeIds): array;

    /**
     * Take the header of store views from a menu, so that they show the theme's own menu again
     *
     * A store view whose header shows another menu is left as it is.
     *
     * @param int $menuId
     * @param list<int> $storeIds
     * @return list<int> The store views whose header showed this menu, in ascending order
     */
    public function free(int $menuId, array $storeIds): array;
}
