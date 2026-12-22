<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenPictureInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenTabInterface;

/**
 * Everything a written menu answers through its contracts, as plain arrays, so two menus can be compared whole
 */
class WrittenDump
{
    /**
     * @return array<string, mixed>
     */
    public static function menu(WrittenMenuInterface $menu): array
    {
        return [
            'head' => self::head($menu->getHead()),
            'name' => $menu->getName(),
            'design' => $menu->getDesign()->toArray(),
            'entries' => array_map(self::entry(...), $menu->getEntries()),
        ];
    }

    /**
     * The keys of every entry, tab, column and block a written menu holds, in the order it holds them
     *
     * @return list<string>
     */
    public static function keys(WrittenMenuInterface $menu): array
    {
        return self::keysIn(self::menu($menu)['entries']);
    }

    /**
     * @return list<string>
     */
    private static function keysIn(mixed $dumped): array
    {
        if (!is_array($dumped)) {
            return [];
        }
        $keys = isset($dumped['key']) && is_string($dumped['key']) ? [$dumped['key']] : [];
        foreach ($dumped as $field => $value) {
            if ($field !== 'key') {
                $keys = [...$keys, ...self::keysIn($value)];
            }
        }

        return $keys;
    }

    /**
     * @return list<mixed>
     */
    private static function head(WrittenHeadInterface $head): array
    {
        return [
            $head->getMenuId(),
            $head->getStoreId(),
            $head->getCode(),
            $head->getRevision(),
            $head->getBarHash(),
            $head->getSubmenusHash(),
            $head->getRules(),
            $head->hasPageRules(),
            $head->hasSubmenus(),
            $head->getBlockKinds(),
            $head->getCacheTags(),
            $head->getPictures(),
            $head->getSubmenus(),
            $head->getStylesHash(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function entry(WrittenEntryInterface $entry): array
    {
        return [
            'key' => $entry->getKey(),
            'part' => $entry->getPartId(),
            'title' => $entry->getTitle(),
            'link' => self::link($entry->getLink()),
            'badge' => $entry->getBadge(),
            'highlighted' => $entry->isHighlighted(),
            'count' => $entry->getCount(),
            'picture' => self::picture($entry->getPicture()),
            'swatch' => $entry->getSwatch(),
            'hidden' => $entry->getHidden(),
            'submenu' => self::submenu($entry->getSubmenu()),
            'design' => self::design($entry->getDesign()),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function submenu(?WrittenSubmenuInterface $submenu): ?array
    {
        return $submenu === null ? null : [
            'kind' => $submenu->getKind(),
            'full' => $submenu->isFullWidth(),
            'entries' => array_map(self::entry(...), $submenu->getEntries()),
            'columns' => array_map(self::column(...), $submenu->getColumns()),
            'tabs' => array_map(self::tab(...), $submenu->getTabs()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function tab(WrittenTabInterface $tab): array
    {
        return [
            'key' => $tab->getKey(),
            'part' => $tab->getPartId(),
            'title' => $tab->getTitle(),
            'link' => self::link($tab->getLink()),
            'count' => $tab->getCount(),
            'columns' => array_map(self::column(...), $tab->getColumns()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function column(WrittenColumnInterface $column): array
    {
        return [
            'key' => $column->getKey(),
            'part' => $column->getPartId(),
            'width' => $column->getWidth(),
            'widths' => $column->getWidths(),
            'hidden' => $column->getHidden(),
            'blocks' => array_map(self::block(...), $column->getBlocks()),
            'design' => self::design($column->getDesign()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function block(WrittenBlockInterface $block): array
    {
        $all = $block->getAll();

        return [
            'key' => $block->getKey(),
            'part' => $block->getPartId(),
            'kind' => $block->getKind(),
            'title' => $block->getTitle(),
            'entries' => array_map(self::entry(...), $block->getEntries()),
            'all' => $all === null ? null : self::entry($all),
            'picture' => self::picture($block->getPicture()),
            'link' => self::link($block->getLink()),
            'values' => $block->getValues(),
            'hidden' => $block->getHidden(),
            'tags' => $block->getCacheTags(),
            'design' => self::design($block->getDesign()),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function design(?WrittenDesignInterface $design): ?array
    {
        return $design === null ? null : [
            'values' => $design->getValues(),
            'icon' => $design->getIcon(),
            'icon set' => $design->getIconSet(),
            'picture' => self::picture($design->getPicture()),
            'place' => $design->getIconPlace(),
        ];
    }

    /**
     * @return list<mixed>|null
     */
    private static function link(?WrittenLinkInterface $link): ?array
    {
        return $link === null ? null : [$link->getUrl(), $link->isExternal(), $link->getTarget()];
    }

    /**
     * @return list<mixed>|null
     */
    private static function picture(?WrittenPictureInterface $picture): ?array
    {
        return $picture === null ? null : [
            $picture->getUrl(),
            $picture->getUrl2x(),
            $picture->getWidth(),
            $picture->getHeight(),
            $picture->getAlt(),
        ];
    }
}
