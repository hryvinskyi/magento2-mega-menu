<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written\Document;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenPictureInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenTabInterface;

/**
 * Turns a written menu into the module's stored document, as arrays ready to be encoded
 *
 * A value that holds its default — no link, no badge, an empty list — is left out, so a page that reads the
 * document reads no more than it prints; `DocumentReader` gives every value left out its default back. The same
 * arrays are what the menu's hashes are taken over, so a hash follows exactly what is stored.
 */
class DocumentWriter
{
    /**
     * The version of the document this writer writes
     */
    public const VERSION = 1;

    /**
     * The document of a written menu with its head
     *
     * @param WrittenMenuInterface $menu
     * @return array<string, mixed>
     */
    public function menu(WrittenMenuInterface $menu): array
    {
        return [
            'v' => self::VERSION,
            'head' => $this->head($menu->getHead()),
            'name' => $menu->getName(),
            'design' => $menu->getDesign()->toArray(),
            'bar' => array_map(fn (WrittenEntryInterface $entry): array => $this->entry($entry), $menu->getEntries()),
        ];
    }

    /**
     * An entry, with what opens under it or without it
     *
     * @param WrittenEntryInterface $entry
     * @param bool $withSubmenu false writes the entry as the bar prints it: the kind of its submenu and nothing in it
     * @return array<string, mixed>
     */
    public function entry(WrittenEntryInterface $entry, bool $withSubmenu = true): array
    {
        $submenu = $entry->getSubmenu();

        return array_filter([
            'key' => $entry->getKey(),
            'part' => $entry->getPartId(),
            't' => $entry->getTitle(),
            'link' => $this->link($entry->getLink()),
            'badge' => $entry->getBadge(),
            'hl' => $entry->isHighlighted(),
            'n' => $entry->getCount(),
            'pic' => $this->picture($entry->getPicture()),
            'sw' => $entry->getSwatch(),
            'hide' => $entry->getHidden(),
            'sub' => $submenu === null ? null : ($withSubmenu ? $this->submenu($submenu) : $submenu->getKind()),
        ], $this->isWritten(...));
    }

    /**
     * What opens under an entry
     *
     * @param WrittenSubmenuInterface $submenu
     * @return array<string, mixed>
     */
    public function submenu(WrittenSubmenuInterface $submenu): array
    {
        return array_filter([
            'k' => $submenu->getKind(),
            'full' => $submenu->isFullWidth(),
            'entries' => array_map(fn (WrittenEntryInterface $e): array => $this->entry($e), $submenu->getEntries()),
            'cols' => array_map(fn (WrittenColumnInterface $c): array => $this->column($c), $submenu->getColumns()),
            'tabs' => array_map(fn (WrittenTabInterface $tab): array => $this->tab($tab), $submenu->getTabs()),
        ], $this->isWritten(...));
    }

    /**
     * The head of a written menu; every value is written
     *
     * @param WrittenHeadInterface $head
     * @return array<string, mixed>
     */
    private function head(WrittenHeadInterface $head): array
    {
        return [
            'menu' => $head->getMenuId(),
            'store' => $head->getStoreId(),
            'code' => $head->getCode(),
            'rev' => $head->getRevision(),
            'bar' => $head->getBarHash(),
            'subs' => $head->getSubmenusHash(),
            'rules' => (object)$head->getRules(),
            'pageRules' => $head->hasPageRules(),
            'submenus' => $head->hasSubmenus(),
            'kinds' => $head->getBlockKinds(),
            'tags' => $head->getCacheTags(),
            'pictureLoading' => $head->getPictures(),
            'submenuLoading' => $head->getSubmenus(),
        ];
    }

    /**
     * One tab of a tabbed submenu
     *
     * @param WrittenTabInterface $tab
     * @return array<string, mixed>
     */
    private function tab(WrittenTabInterface $tab): array
    {
        return array_filter([
            'key' => $tab->getKey(),
            'part' => $tab->getPartId(),
            't' => $tab->getTitle(),
            'link' => $this->link($tab->getLink()),
            'n' => $tab->getCount(),
            'cols' => array_map(fn (WrittenColumnInterface $c): array => $this->column($c), $tab->getColumns()),
        ], $this->isWritten(...));
    }

    /**
     * A column of a panel or a tab
     *
     * @param WrittenColumnInterface $column
     * @return array<string, mixed>
     */
    private function column(WrittenColumnInterface $column): array
    {
        return array_filter([
            'key' => $column->getKey(),
            'part' => $column->getPartId(),
            'w' => $column->getWidth(),
            'bw' => $column->getWidths(),
            'hide' => $column->getHidden(),
            'blocks' => array_map(fn (WrittenBlockInterface $b): array => $this->block($b), $column->getBlocks()),
        ], $this->isWritten(...));
    }

    /**
     * A block of a column
     *
     * @param WrittenBlockInterface $block
     * @return array<string, mixed>
     */
    private function block(WrittenBlockInterface $block): array
    {
        $all = $block->getAll();

        return array_filter([
            'key' => $block->getKey(),
            'part' => $block->getPartId(),
            'k' => $block->getKind(),
            't' => $block->getTitle(),
            'entries' => array_map(fn (WrittenEntryInterface $e): array => $this->entry($e), $block->getEntries()),
            'all' => $all === null ? null : $this->entry($all),
            'pic' => $this->picture($block->getPicture()),
            'link' => $this->link($block->getLink()),
            'values' => $block->getValues(),
            'hide' => $block->getHidden(),
            'tags' => $block->getCacheTags(),
        ], $this->isWritten(...));
    }

    /**
     * Where something leads
     *
     * @param WrittenLinkInterface|null $link
     * @return array<string, mixed>|null
     */
    private function link(?WrittenLinkInterface $link): ?array
    {
        return $link === null ? null : array_filter([
            'u' => $link->getUrl(),
            'x' => $link->isExternal(),
            'to' => $link->getTarget(),
        ], $this->isWritten(...));
    }

    /**
     * A picture
     *
     * @param WrittenPictureInterface|null $picture
     * @return array<string, mixed>|null
     */
    private function picture(?WrittenPictureInterface $picture): ?array
    {
        return $picture === null ? null : [
            'u' => $picture->getUrl(),
            'u2' => $picture->getUrl2x(),
            'w' => $picture->getWidth(),
            'h' => $picture->getHeight(),
            'alt' => $picture->getAlt(),
        ];
    }

    /**
     * Whether a value differs from its default and so is written; a count of 0 is a count, and is written
     *
     * @param mixed $value
     * @return bool
     */
    private function isWritten(mixed $value): bool
    {
        return $value !== null && $value !== '' && $value !== false && $value !== [];
    }
}
