<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu\Factory;

use Hryvinskyi\MegaMenu\Model\Menu\MenuDesignFactory;
use Hryvinskyi\MegaMenu\Model\Menu\MenuFactory;
use Hryvinskyi\MegaMenu\Model\Menu\MenuFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Version\VersionFactory;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * Delegates to the generated factories of menus, Designs and versions
 *
 * Each value is created empty and filled afterwards, never through a constructor argument: what was read from
 * storage or typed by a person would otherwise travel to the generated factory, which reads a nested `instance` or
 * `argument` key of an array argument as wiring.
 */
class MenuFactoryAdapter implements MenuFactoryInterface
{
    /**
     * @param MenuFactory $menus
     * @param MenuDesignFactory $designs
     * @param VersionFactory $versions
     */
    public function __construct(
        private readonly MenuFactory $menus,
        private readonly MenuDesignFactory $designs,
        private readonly VersionFactory $versions
    ) {
    }

    /**
     * @inheritDoc
     */
    public function menu(
        int $id,
        string $code,
        string $name,
        string $place,
        array $storeIds,
        string $updatedAt,
        string $updatedBy
    ): MenuInterface {
        return $this->menus->create()->withData($id, $code, $name, $place, $storeIds, $updatedAt, $updatedBy);
    }

    /**
     * @inheritDoc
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
    ): MenuDesignInterface {
        return $this->designs->create()->withChoices(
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

    /**
     * @inheritDoc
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
    ): VersionInterface {
        return $this->versions->create()->withData(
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
