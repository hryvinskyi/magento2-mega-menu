<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Visit;

use Hryvinskyi\MegaMenu\Model\Written\WrittenMenuFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VariantInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenTabInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\ColumnFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\EntryFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\TabFactoryInterface;

/**
 * A written menu without the parts a variant hides, and without what that leaves empty
 *
 * An entry, a category group's entries (they carry the group's part) and a block are left out with everything inside
 * them. Then a column with no block left goes, and a dropdown, a panel or tabs with nothing left in them go, the entry
 * above them staying as a plain link. A tab stays though its panel lost every column: it has a link of its own. What
 * nothing touched is kept as the same object; the head is the written menu's own.
 */
class MenuPreparation
{
    /**
     * @param EntryFactoryInterface $writtenEntries
     * @param TabFactoryInterface $writtenTabs
     * @param ColumnFactoryInterface $writtenColumns
     * @param WrittenMenuFactoryInterface $menus
     */
    public function __construct(
        private readonly EntryFactoryInterface $writtenEntries,
        private readonly TabFactoryInterface $writtenTabs,
        private readonly ColumnFactoryInterface $writtenColumns,
        private readonly WrittenMenuFactoryInterface $menus
    ) {
    }

    /**
     * The menu as the variant shows it
     *
     * @param WrittenMenuInterface $menu
     * @param VariantInterface $variant
     * @return WrittenMenuInterface
     */
    public function prepare(WrittenMenuInterface $menu, VariantInterface $variant): WrittenMenuInterface
    {
        if ($variant->getKey() === '') {
            return $menu;
        }
        $entries = $menu->getEntries();
        $shown = $this->entries($entries, $variant);

        return $shown === $entries
            ? $menu
            : $this->menus->menu($menu->getHead(), $menu->getName(), $menu->getDesign(), $shown);
    }

    /**
     * The entries the variant shows, each with what it shows of its submenu
     *
     * @param list<WrittenEntryInterface> $entries
     * @param VariantInterface $variant
     * @return list<WrittenEntryInterface>
     */
    private function entries(array $entries, VariantInterface $variant): array
    {
        $shown = [];
        foreach ($entries as $entry) {
            if (!$variant->hides($entry->getPartId())) {
                $shown[] = $this->entry($entry, $variant);
            }
        }

        return $shown;
    }

    /**
     * An entry with what the variant shows of its submenu; a plain link when that is nothing
     *
     * @param WrittenEntryInterface $entry
     * @param VariantInterface $variant
     * @return WrittenEntryInterface
     */
    private function entry(WrittenEntryInterface $entry, VariantInterface $variant): WrittenEntryInterface
    {
        $submenu = $entry->getSubmenu();
        if ($submenu === null) {
            return $entry;
        }
        $shown = $this->submenu($submenu, $variant);

        return $shown === $submenu ? $entry : $this->writtenEntries->entry(
            $entry->getKey(),
            $entry->getPartId(),
            $entry->getTitle(),
            $entry->getLink(),
            $shown,
            $entry->getBadge(),
            $entry->isHighlighted(),
            $entry->getCount(),
            $entry->getPicture(),
            $entry->getSwatch(),
            $entry->getHidden(),
            $entry->getDesign()
        );
    }

    /**
     * What the variant shows of a submenu; null when that is nothing
     *
     * @param WrittenSubmenuInterface $submenu
     * @param VariantInterface $variant
     * @return WrittenSubmenuInterface|null
     */
    private function submenu(WrittenSubmenuInterface $submenu, VariantInterface $variant): ?WrittenSubmenuInterface
    {
        $entries = $this->entries($submenu->getEntries(), $variant);
        $columns = $this->columns($submenu->getColumns(), $variant);
        $tabs = array_map(
            fn (WrittenTabInterface $tab): WrittenTabInterface => $this->tab($tab, $variant),
            $submenu->getTabs()
        );
        if ($entries === $submenu->getEntries() && $columns === $submenu->getColumns()
            && $tabs === $submenu->getTabs()
        ) {
            return $submenu;
        }
        if ($entries === [] && $columns === [] && $tabs === []) {
            return null;
        }

        return $this->menus->submenu($submenu->getKind(), $submenu->isFullWidth(), $entries, $columns, $tabs);
    }

    /**
     * A tab with the columns the variant shows; kept with none, for its own link
     *
     * @param WrittenTabInterface $tab
     * @param VariantInterface $variant
     * @return WrittenTabInterface
     */
    private function tab(WrittenTabInterface $tab, VariantInterface $variant): WrittenTabInterface
    {
        $columns = $this->columns($tab->getColumns(), $variant);

        return $columns === $tab->getColumns() ? $tab : $this->writtenTabs->tab(
            $tab->getKey(),
            $tab->getPartId(),
            $tab->getTitle(),
            $tab->getLink(),
            $tab->getCount(),
            $columns
        );
    }

    /**
     * The columns that keep a block the variant shows, each with only those blocks
     *
     * @param list<WrittenColumnInterface> $columns
     * @param VariantInterface $variant
     * @return list<WrittenColumnInterface>
     */
    private function columns(array $columns, VariantInterface $variant): array
    {
        $shown = [];
        foreach ($columns as $column) {
            $blocks = $column->getBlocks();
            $kept = [];
            foreach ($blocks as $block) {
                if (!$variant->hides($block->getPartId())) {
                    $kept[] = $block;
                }
            }
            if ($kept === $blocks) {
                $shown[] = $column;
                continue;
            }
            if ($kept !== []) {
                $shown[] = $this->writtenColumns->column(
                    $column->getKey(),
                    $column->getPartId(),
                    $column->getWidth(),
                    $column->getWidths(),
                    $column->getHidden(),
                    $kept,
                    $column->getDesign()
                );
            }
        }

        return $shown;
    }
}
