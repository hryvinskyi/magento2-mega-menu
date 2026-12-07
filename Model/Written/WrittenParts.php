<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;

/**
 * Walks what a written menu holds: the parts of the tree it was written from, and its blocks
 */
class WrittenParts
{
    /**
     * The identifiers of the parts something was written from, each once, in the order they first appear
     *
     * @param list<WrittenEntryInterface> $entries
     * @return list<string>
     */
    public function partIds(array $entries): array
    {
        $ids = [];
        foreach ($entries as $entry) {
            $ids[] = $entry->getPartId();
            $submenu = $entry->getSubmenu();
            if ($submenu === null) {
                continue;
            }
            $ids = [...$ids, ...$this->partIds($submenu->getEntries()), ...$this->ofColumns($submenu->getColumns())];
            foreach ($submenu->getTabs() as $tab) {
                $ids = [...$ids, $tab->getPartId(), ...$this->ofColumns($tab->getColumns())];
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Every block written, in the order the menu holds them
     *
     * @param list<WrittenEntryInterface> $entries
     * @return list<WrittenBlockInterface>
     */
    public function blocks(array $entries): array
    {
        $blocks = [];
        foreach ($entries as $entry) {
            $submenu = $entry->getSubmenu();
            if ($submenu === null) {
                continue;
            }
            $blocks = [...$blocks, ...$this->blocks($submenu->getEntries())];
            $columns = $submenu->getColumns();
            foreach ($submenu->getTabs() as $tab) {
                $columns = [...$columns, ...$tab->getColumns()];
            }
            foreach ($columns as $column) {
                $blocks = [...$blocks, ...$column->getBlocks()];
            }
        }

        return $blocks;
    }

    /**
     * The identifiers of columns and of what their blocks hold
     *
     * @param list<WrittenColumnInterface> $columns
     * @return list<string>
     */
    private function ofColumns(array $columns): array
    {
        $ids = [];
        foreach ($columns as $column) {
            $ids[] = $column->getPartId();
            foreach ($column->getBlocks() as $block) {
                $all = $block->getAll();
                $ids = [...$ids, $block->getPartId(), ...$this->partIds($block->getEntries())];
                if ($all !== null) {
                    $ids[] = $all->getPartId();
                }
            }
        }

        return $ids;
    }
}
