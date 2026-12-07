<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

/**
 * Removes a menu of the shop
 */
interface MenuDeletionInterface
{
    /**
     * Delete a menu with everything that belongs to it
     *
     * Its store views, its versions, its header slots and its written copies go with it, by the tables' cascade.
     *
     * @param int $menuId
     * @return void
     */
    public function delete(int $menuId): void;
}
