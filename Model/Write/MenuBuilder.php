<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\ExpressionTree\Api\Exception\InvalidExpressionException;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewScopeInterface;
use Hryvinskyi\MegaMenu\Model\Write\AmongLinks\LinksWriterInterface;
use Hryvinskyi\MegaMenu\Model\Write\Head\HeadWriter;
use Hryvinskyi\MegaMenu\Model\Written\WrittenMenuFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;

/**
 * Turns a menu's tree into what one store view shows: the bar, its dropdowns, panels and tabs, with names,
 * addresses, categories and figures answered from the shop
 *
 * Each part of the top level is replaced by the entries its kind yields — an item one entry or none, a category
 * group one per category it holds. The builder holds no rule of its own: the kinds, the submenus and the blocks
 * write themselves; it starts the write, hands the top level over and writes the head. Nothing is stored here.
 */
class MenuBuilder
{
    /**
     * @param StoreViewScopeInterface $storeViews
     * @param WriteContextFactoryInterface $contexts
     * @param BarCategories $barCategories
     * @param WriteSession $session
     * @param LinksWriterInterface $links
     * @param HeadWriter $heads
     * @param WrittenMenuFactoryInterface $menus
     */
    public function __construct(
        private readonly StoreViewScopeInterface $storeViews,
        private readonly WriteContextFactoryInterface $contexts,
        private readonly BarCategories $barCategories,
        private readonly WriteSession $session,
        private readonly LinksWriterInterface $links,
        private readonly HeadWriter $heads,
        private readonly WrittenMenuFactoryInterface $menus
    ) {
    }

    /**
     * The menu as one store view shows it
     *
     * @param MenuInterface $menu
     * @param TreeInterface $tree the tree the store view is shown
     * @param MenuDesignInterface $design the Design that tree is shown in
     * @param int $storeId
     * @param bool $emptyParts whether a column without a block and a block with nothing to show are written too
     * @return WrittenMenuInterface
     * @throws InvalidExpressionException When a display rule the tree holds is not one about a visit
     * @throws \JsonException When a text of the menu cannot be encoded
     */
    public function build(
        MenuInterface $menu,
        TreeInterface $tree,
        MenuDesignInterface $design,
        int $storeId,
        bool $emptyParts = false
    ): WrittenMenuInterface {
        $context = $this->contexts->context(
            $storeId,
            $this->storeViews->codeOf($storeId),
            $this->storeViews->websiteOf($storeId),
            null,
            $emptyParts
        );
        $parts = $tree->getParts();
        $this->session->start($this->barCategories->of($parts, $context));
        $bar = $this->links->entries($parts, $context);

        return $this->menus->menu(
            $this->heads->head($menu, $design, $storeId, $tree, $bar),
            $menu->getName(),
            $design,
            $bar
        );
    }
}
