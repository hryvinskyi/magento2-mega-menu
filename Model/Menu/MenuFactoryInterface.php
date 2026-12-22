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
     * @param string $accent `#rrggbb` in lower case, or '' for the theme's own
     * @param bool $bottomBar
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
        string $submenus,
        string $accent,
        bool $bottomBar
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
     * @param string|null $design the stored Design; null for a campaign
     * @param string|null $placement The placement stored with a draft or scheduled publication
     * @param bool $applied Whether the publication's placement has been applied or superseded
     * @param int|null $restoredFrom The number of the published version the draft was put back from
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
        int $revision,
        ?string $design,
        ?string $placement,
        bool $applied,
        ?int $restoredFrom
    ): VersionInterface;
}
