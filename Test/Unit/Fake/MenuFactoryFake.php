<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Menu\Menu;
use Hryvinskyi\MegaMenu\Model\Menu\MenuDesign;
use Hryvinskyi\MegaMenu\Model\Menu\MenuDesignReader;
use Hryvinskyi\MegaMenu\Model\Menu\MenuFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Version\StoredPlacement;
use Hryvinskyi\MegaMenu\Model\Version\Version;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * Builds the module's menus, Designs and versions, as the generated factories do in the shop
 *
 * A version is built at its first revision unless a test says which, since most tests are about something else. A
 * draft that stores no placement is placed where its menu is in the menus a test gives, in a shop with store view 1
 * unless a test says which store views it has.
 */
class MenuFactoryFake implements MenuFactoryInterface
{
    /**
     * @param list<MenuInterface> $menus the menus a draft that stores no placement is placed like
     * @param list<int> $storeIds the store views of the shop
     */
    public function __construct(private readonly array $menus = [], private readonly array $storeIds = [1])
    {
    }

    public function menu(
        int $id,
        string $code,
        string $name,
        string $place,
        array $storeIds,
        string $updatedAt,
        string $updatedBy
    ): MenuInterface {
        return (new Menu())->withData($id, $code, $name, $place, $storeIds, $updatedAt, $updatedBy);
    }

    public function design(
        string $align,
        bool $uppercase,
        array $barFrom,
        string $trigger,
        string $animation,
        string $mobile,
        string $pictures,
        string $submenus,
        string $accent = '',
        bool $bottomBar = false
    ): MenuDesignInterface {
        return (new MenuDesign())->withChoices(
            $align,
            $uppercase,
            $barFrom,
            $trigger,
            $animation,
            $mobile,
            $pictures,
            $submenus,
            $accent,
            $bottomBar
        );
    }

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
        int $revision = 1,
        ?string $design = null,
        ?string $placement = null,
        bool $applied = false,
        ?int $restoredFrom = null
    ): VersionInterface {
        $placements = new StoredPlacement(
            new MenuStoreFake($this->menus),
            new PlacementFactoryFake(),
            new StoreViewsFake(storeIds: $this->storeIds)
        );

        return (new Version(TreeFixture::parser(), new MenuDesignReader($this), $placements))->withData(
            $id,
            $menuId,
            $kind,
            $number,
            $name,
            $tree,
            $changes,
            $liveFrom,
            $startsAt,
            $endsAt,
            $savedAt,
            $savedBy,
            $note,
            $revision,
            $design,
            $placement,
            $applied,
            $restoredFrom
        );
    }
}
