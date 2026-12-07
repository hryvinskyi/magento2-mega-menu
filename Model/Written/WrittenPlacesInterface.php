<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

/**
 * Where the shop has written menus: which menus and store views, and the store views of one menu
 */
interface WrittenPlacesInterface
{
    /**
     * Get the store views a menu has a written menu for
     *
     * @param int $menuId
     * @return list<int> In ascending order
     */
    public function storeIdsOf(int $menuId): array;

    /**
     * Get every menu and store view that has a written menu, or whose header shows the menu
     *
     * @return array<int, list<int>> Menu id → store views, in ascending order
     */
    public function pairs(): array;
}
