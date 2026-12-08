<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * Creates the menus, Designs and versions the stores read; each method creates one object from its arguments and
 * computes nothing
 */
interface MenuFactoryInterface
{
    /**
     * A menu
     *
     * @param int $id
     * @param string $code
     * @param string $name
     * @param string $place
     * @param list<int> $storeIds
     * @param MenuDesignInterface $design
     * @param string $updatedAt
     * @param string $updatedBy
     * @return MenuInterface
     */
    public function menu(
        int $id,
        string $code,
        string $name,
        string $place,
        array $storeIds,
        MenuDesignInterface $design,
        string $updatedAt,
        string $updatedBy
    ): MenuInterface;

    /**
     * A menu's Design
     *
     * @param string $align
     * @param bool $uppercase
     * @param array<string,string> $barFrom breakpoint set → breakpoint name
     * @param string $trigger
     * @param string $animation
     * @param string $mobile
     * @param string $pictures
     * @param string $submenus
     * @return MenuDesignInterface
     */
    public function design(
        string $align,
        bool $uppercase,
        array $barFrom,
        string $trigger,
        string $animation,
        string $mobile,
        string $pictures,
        string $submenus
    ): MenuDesignInterface;

    /**
     * A version as stored; its tree and its changes are read when first asked for
     *
     * @param int $id
     * @param int $menuId
     * @param string $kind
     * @param int|null $number
     * @param string $name
     * @param string|null $tree the stored tree
     * @param string|null $changes the stored changes
     * @param string|null $liveFrom
     * @param string|null $startsAt
     * @param string|null $endsAt
     * @param string $savedAt
     * @param string $savedBy
     * @param string $note
     * @param int $revision how many times its tree has been stored
     * @return VersionInterface
     */
    public function version(
        int $id,
        int $menuId,
        string $kind,
        ?int $number,
        string $name,
        ?string $tree,
        ?string $changes,
        ?string $liveFrom,
        ?string $startsAt,
        ?string $endsAt,
        string $savedAt,
        string $savedBy,
        string $note,
        int $revision
    ): VersionInterface;
}
