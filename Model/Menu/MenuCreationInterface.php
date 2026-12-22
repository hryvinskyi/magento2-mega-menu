<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;

/**
 * Writes a new menu of the shop
 *
 * The write records who created the menu and when. Instants are in UTC.
 */
interface MenuCreationInterface
{
    /**
     * Store a new menu with the store views it serves and its draft, all or nothing
     *
     * Two menus never share an identifier: the database's unique index refuses the second, so two creations of one
     * identifier at the same moment cannot both succeed.
     *
     * @param string $code The identifier
     * @param string $name
     * @param string $place One of the places of a menu
     * @param list<int> $storeIds
     * @param MenuDesignInterface $design The Design the menu's draft starts with
     * @param TreeInterface $draft The tree the menu's draft starts with
     * @param string $actor Who creates it: an admin's user name, or `console`
     * @return int The new menu's id
     * @throws MenuRefusedException With the reason "identifier taken" when another menu has the identifier
     */
    public function insert(
        string $code,
        string $name,
        string $place,
        array $storeIds,
        MenuDesignInterface $design,
        TreeInterface $draft,
        string $actor
    ): int;
}
