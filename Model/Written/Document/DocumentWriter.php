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
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenDesignInterface;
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
 * arrays are what the menu's hashes are taken over, so a hash follows exactly what is stored. Written without its style
 * values — the values of each part's own design and every swatch that is a colour — a part is what its markup
 * prints: those values are printed by the menu's stylesheet alone.
 */
class DocumentWriter
{
    /**
     * The version of the document this writer writes
     */
    public const VERSION = 1;

    /**
     * How a swatch that is a colour begins
     */
    private const COLOUR = '#';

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
     * @param bool $styles false leaves out its style values and those of everything inside it
     * @return array<string, mixed>
     */
    public function entry(WrittenEntryInterface $entry, bool $withSubmenu = true, bool $styles = true): array
    {
        $submenu = $entry->getSubmenu();
        $swatch = $entry->getSwatch();

        return array_filter([
            'key' => $entry->getKey(),
            'part' => $entry->getPartId(),
            't' => $entry->getTitle(),
            'link' => $this->link($entry->getLink()),
            'badge' => $entry->getBadge(),
            'hl' => $entry->isHighlighted(),
            'n' => $entry->getCount(),
            'pic' => $this->picture($entry->getPicture()),
            'sw' => $styles || !str_starts_with($swatch, self::COLOUR) ? $swatch : '',
            'hide' => $entry->getHidden(),
            'ds' => $this->design($entry->getDesign(), $styles),
            'sub' => $submenu === null
                ? null
                : ($withSubmenu ? $this->submenu($submenu, $styles) : $submenu->getKind()),
        ], $this->isWritten(...));
    }

    /**
     * What opens under an entry
     *
     * @param WrittenSubmenuInterface $submenu
     * @param bool $styles false leaves out the style values of everything inside it
     * @return array<string, mixed>
     */
    public function submenu(WrittenSubmenuInterface $submenu, bool $styles = true): array
    {
        return array_filter([
            'k' => $submenu->getKind(),
            'full' => $submenu->isFullWidth(),
            'entries' => array_map(
                fn (WrittenEntryInterface $e): array => $this->entry($e, true, $styles),
                $submenu->getEntries()
            ),
            'cols' => array_map(
                fn (WrittenColumnInterface $c): array => $this->column($c, $styles),
                $submenu->getColumns()
            ),
            'tabs' => array_map(fn (WrittenTabInterface $tab): array => $this->tab($tab, $styles), $submenu->getTabs()),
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
            'styles' => $head->getStylesHash(),
        ];
    }

    /**
     * One tab of a tabbed submenu
     *
     * @param WrittenTabInterface $tab
     * @param bool $styles
     * @return array<string, mixed>
     */
    private function tab(WrittenTabInterface $tab, bool $styles): array
    {
        return array_filter([
            'key' => $tab->getKey(),
            'part' => $tab->getPartId(),
            't' => $tab->getTitle(),
            'link' => $this->link($tab->getLink()),
            'n' => $tab->getCount(),
            'cols' => array_map(
                fn (WrittenColumnInterface $c): array => $this->column($c, $styles),
                $tab->getColumns()
            ),
        ], $this->isWritten(...));
    }

    /**
     * A column of a panel or a tab
     *
     * @param WrittenColumnInterface $column
     * @param bool $styles
     * @return array<string, mixed>
     */
    private function column(WrittenColumnInterface $column, bool $styles): array
    {
        return array_filter([
            'key' => $column->getKey(),
            'part' => $column->getPartId(),
            'w' => $column->getWidth(),
            'bw' => $column->getWidths(),
            'hide' => $column->getHidden(),
            'ds' => $this->design($column->getDesign(), $styles),
            'blocks' => array_map(
                fn (WrittenBlockInterface $b): array => $this->block($b, $styles),
                $column->getBlocks()
            ),
        ], $this->isWritten(...));
    }

    /**
     * A block of a column
     *
     * @param WrittenBlockInterface $block
     * @param bool $styles
     * @return array<string, mixed>
     */
    private function block(WrittenBlockInterface $block, bool $styles): array
    {
        $all = $block->getAll();

        return array_filter([
            'key' => $block->getKey(),
            'part' => $block->getPartId(),
            'k' => $block->getKind(),
            't' => $block->getTitle(),
            'entries' => array_map(
                fn (WrittenEntryInterface $e): array => $this->entry($e, true, $styles),
                $block->getEntries()
            ),
            'all' => $all === null ? null : $this->entry($all, true, $styles),
            'pic' => $this->picture($block->getPicture()),
            'link' => $this->link($block->getLink()),
            'values' => $block->getValues(),
            'hide' => $block->getHidden(),
            'tags' => $block->getCacheTags(),
            'ds' => $this->design($block->getDesign(), $styles),
        ], $this->isWritten(...));
    }

    /**
     * A part's own design: its values, the icon or the picture beside its title, and where that stands
     *
     * Where the icon stands is written only beside an icon or a picture, so a design left with nothing is not written.
     *
     * @param WrittenDesignInterface|null $design
     * @param bool $styles false leaves out its values
     * @return array<string, mixed>|null
     */
    private function design(?WrittenDesignInterface $design, bool $styles): ?array
    {
        if ($design === null) {
            return null;
        }
        $written = array_filter([
            'v' => $styles ? $design->getValues() : [],
            'ic' => $design->getIcon(),
            'set' => $design->getIconSet(),
            'pic' => $this->picture($design->getPicture()),
        ], $this->isWritten(...));
        if (isset($written['ic']) || isset($written['pic'])) {
            $written['at'] = $design->getIconPlace();
        }

        return $written;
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
