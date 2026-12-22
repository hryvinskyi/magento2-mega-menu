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
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;

/**
 * Walks what a written menu holds: the parts of the tree it was written from, its blocks and its style values
 *
 * @phpstan-type Values array<string, int|bool|string|array<string, int|bool|string>>
 * @phpstan-type Styles array{parts: array<string, Values>, swatches: array<string, string>}
 */
class WrittenParts
{
    private const COLOUR = '#';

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
     * Get what a menu's stylesheet prints
     *
     * The values of each part's own design, by the part's identifier, and each swatch that is a colour, by the key of
     * the entry that shows it.
     *
     * @param list<WrittenEntryInterface> $entries
     * @return Styles
     */
    public function styles(array $entries): array
    {
        $styles = ['parts' => [], 'swatches' => []];
        $this->stylesOfEntries($entries, $styles);
        ksort($styles['parts']);
        ksort($styles['swatches']);

        return $styles;
    }

    /**
     * Adds the style values of entries and of everything under them
     *
     * @param list<WrittenEntryInterface> $entries
     * @param Styles $styles
     * @return void
     */
    private function stylesOfEntries(array $entries, array &$styles): void
    {
        foreach ($entries as $entry) {
            $this->addDesign($entry->getPartId(), $entry->getDesign(), $styles);
            if (str_starts_with($entry->getSwatch(), self::COLOUR)) {
                $styles['swatches'][$entry->getKey()] = $entry->getSwatch();
            }
            $submenu = $entry->getSubmenu();
            if ($submenu === null) {
                continue;
            }
            $this->stylesOfEntries($submenu->getEntries(), $styles);
            $columns = $submenu->getColumns();
            foreach ($submenu->getTabs() as $tab) {
                $columns = [...$columns, ...$tab->getColumns()];
            }
            foreach ($columns as $column) {
                $this->addDesign($column->getPartId(), $column->getDesign(), $styles);
                foreach ($column->getBlocks() as $block) {
                    $this->addDesign($block->getPartId(), $block->getDesign(), $styles);
                    $all = $block->getAll();
                    $inner = $block->getEntries();
                    $this->stylesOfEntries($all === null ? $inner : [...$inner, $all], $styles);
                }
            }
        }
    }

    /**
     * Adds the values of a part's own design, when it has any
     *
     * @param string $partId
     * @param WrittenDesignInterface|null $design
     * @param Styles $styles
     * @return void
     */
    private function addDesign(string $partId, ?WrittenDesignInterface $design, array &$styles): void
    {
        $values = $design?->getValues() ?? [];
        if ($values !== []) {
            $styles['parts'][$partId] = $values;
        }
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
