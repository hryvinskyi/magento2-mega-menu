<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenTabInterface;

/**
 * Creates a written menu, its head, and a submenu read back from storage; each method creates one object from its
 * arguments and computes nothing
 *
 * The values a block kind writes come from the published factories of the written values, which block kinds of any
 * module use; a written
 * menu as a whole is made only by this module.
 */
interface WrittenMenuFactoryInterface
{
    /**
     * Create a submenu of any kind, as the stored document names it
     *
     * @param string $kind one of the kinds `WrittenSubmenuInterface` names
     * @param bool $fullWidth
     * @param list<WrittenEntryInterface> $entries of a dropdown
     * @param list<WrittenColumnInterface> $columns of a panel
     * @param list<WrittenTabInterface> $tabs
     * @return WrittenSubmenuInterface
     */
    public function submenu(
        string $kind,
        bool $fullWidth,
        array $entries,
        array $columns,
        array $tabs
    ): WrittenSubmenuInterface;

    /**
     * Create the head of a written menu
     *
     * @param int $menuId
     * @param int $storeId
     * @param string $code
     * @param string $revision
     * @param string $barHash
     * @param string $submenusHash
     * @param array<string,string> $rules part ID → the stored form of its display rule
     * @param bool $pageRules whether a rule asks about the page being viewed
     * @param bool $submenus whether an entry of the bar opens a submenu
     * @param list<string> $blockKinds
     * @param list<string> $cacheTags
     * @param string $pictureLoading the menu's own choice of when pictures load; '' as the settings say
     * @param string $submenuLoading the menu's own choice of when submenus load; '' as the settings say
     * @param string $stylesHash a hash of the menu's own stylesheet; '' when it has nothing of its own to style
     * @return WrittenHeadInterface
     */
    public function head(
        int $menuId,
        int $storeId,
        string $code,
        string $revision,
        string $barHash,
        string $submenusHash,
        array $rules,
        bool $pageRules,
        bool $submenus,
        array $blockKinds,
        array $cacheTags,
        string $pictureLoading,
        string $submenuLoading,
        string $stylesHash
    ): WrittenHeadInterface;

    /**
     * Create a written menu
     *
     * @param WrittenHeadInterface $head
     * @param string $name
     * @param MenuDesignInterface $design
     * @param list<WrittenEntryInterface> $entries the bar
     * @return WrittenMenuInterface
     */
    public function menu(
        WrittenHeadInterface $head,
        string $name,
        MenuDesignInterface $design,
        array $entries
    ): WrittenMenuInterface;
}
