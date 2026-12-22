<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Fixture;

use Hryvinskyi\MegaMenu\Model\Menu\MenuCreationInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuDeletionInterface;
use Hryvinskyi\MegaMenu\Model\Version\Versions;
use Hryvinskyi\MegaMenu\Model\Version\VersionStore;
use Hryvinskyi\MegaMenuApi\Api\Data\Menu\MenuPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Version\DraftContentInterface;
use Hryvinskyi\MegaMenuApi\Api\Menu\MenuDesignReaderInterface;
use Hryvinskyi\MegaMenuApi\Api\Menu\MenuPlacementFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\DraftContentFactoryInterface;

/**
 * The module's stores and contracts as the container builds them, and menus stored through them
 */
class Menus
{
    public static function creation(): MenuCreationInterface
    {
        return Objects::get(MenuCreationInterface::class);
    }

    public static function deletion(): MenuDeletionInterface
    {
        return Objects::get(MenuDeletionInterface::class);
    }

    public static function repository(): MenuRepositoryInterface
    {
        return Objects::get(MenuRepositoryInterface::class);
    }

    /**
     * The versions of the menus as the container builds them, in both roles a test reads and writes them through
     *
     * @return Versions
     */
    public static function versions(): Versions
    {
        return Objects::get(Versions::class);
    }

    /**
     * The versions of the menus as the container builds them, in every role a test writes or reads them through
     *
     * @return VersionStore
     */
    public static function versionStore(): VersionStore
    {
        return Objects::get(VersionStore::class);
    }

    public static function parser(): TreeParserInterface
    {
        return Objects::get(TreeParserInterface::class);
    }

    /**
     * A tree whose top level holds items that link nowhere
     *
     * @param list<string> $itemIds
     * @return TreeInterface
     */
    public static function tree(array $itemIds = []): TreeInterface
    {
        $kids = array_map(
            static fn (string $id): array => ['id' => $id, 'k' => 'item', 'link' => ['k' => 'none']],
            $itemIds
        );

        return self::parser()->parse((string)json_encode(['v' => 1, 'kids' => $kids]));
    }

    /**
     * Store a menu whose draft is the tree given
     *
     * @param string $code
     * @param string $name
     * @param list<int> $storeIds
     * @param TreeInterface|null $draft null for a tree with no part
     * @param MenuDesignInterface|null $design null for the default Design
     * @return MenuInterface
     */
    public static function stored(
        string $code,
        string $name,
        array $storeIds = [],
        ?TreeInterface $draft = null,
        ?MenuDesignInterface $design = null
    ): MenuInterface {
        $design ??= self::design();
        $menuId = self::creation()->insert(
            $code,
            $name,
            MenuInterface::PLACE_HEADER,
            $storeIds,
            $design,
            $draft ?? self::tree(),
            'admin'
        );

        return self::repository()->get($menuId);
    }

    /**
     * A Design that differs from a new menu's in the choices given, as they are stored
     *
     * @param array<string, mixed> $choices
     * @return MenuDesignInterface
     */
    public static function design(array $choices = []): MenuDesignInterface
    {
        return Objects::get(MenuDesignReaderInterface::class)->read($choices);
    }

    /**
     * What a save of a draft stores: a tree and a Design, and the placement when one is given
     *
     * @param TreeInterface $tree
     * @param MenuDesignInterface|null $design null for the default Design
     * @param MenuPlacementInterface|null $placement null to leave the draft's placement as it is
     * @return DraftContentInterface
     */
    public static function content(
        TreeInterface $tree,
        ?MenuDesignInterface $design = null,
        ?MenuPlacementInterface $placement = null
    ): DraftContentInterface {
        return Objects::get(DraftContentFactoryInterface::class)->create($tree, $design ?? self::design(), $placement);
    }

    /**
     * Where a menu is to be placed and the store views it is to serve
     *
     * @param string $place One of MenuInterface's PLACE_* constants
     * @param list<int> $storeIds
     * @return MenuPlacementInterface
     */
    public static function placement(string $place, array $storeIds): MenuPlacementInterface
    {
        return Objects::get(MenuPlacementFactoryInterface::class)->create($place, $storeIds);
    }
}
