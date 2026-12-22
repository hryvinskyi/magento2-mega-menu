<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written\Document;

use Hryvinskyi\Icons\Api\IconSetInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidDesignException;
use Hryvinskyi\MegaMenu\Model\Menu\MenuDesignReader;
use Hryvinskyi\MegaMenu\Model\Written\WrittenMenuFactoryInterface;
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
use Hryvinskyi\MegaMenuApi\Api\Written\BlockFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\ColumnFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\DesignFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\EntryFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\LinkFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\PictureFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\TabFactoryInterface;

/**
 * Reads the module's stored document of a written menu back into its values
 *
 * The document is the one `DocumentWriter` wrote; a value it left out takes its default. The values are created
 * through the factory ports, so stored names never reach a generated factory inside an array.
 *
 * A part's own design is printed into a stylesheet, so only what a design field could hold is read back: names of
 * up to eight small letters, holding a number, `true`, a colour written `#rrggbb` in small letters or one word of
 * small letters, or a record of those one level deep. Anything else is left out, and a record left empty with it.
 */
class DocumentReader
{
    private const NAME = '/^[a-z]{1,8}$/D';
    private const WORD = '/^(#[0-9a-f]{6}|[a-z]+)$/D';
    private const ICON_SET = '/^[a-z0-9]+(-[a-z0-9]+)*$/D';

    /**
     * @param EntryFactoryInterface $writtenEntries
     * @param TabFactoryInterface $writtenTabs
     * @param ColumnFactoryInterface $writtenColumns
     * @param BlockFactoryInterface $writtenBlocks
     * @param LinkFactoryInterface $writtenLinks
     * @param PictureFactoryInterface $writtenPictures
     * @param WrittenMenuFactoryInterface $menus
     * @param MenuDesignReader $designs
     * @param DesignFactoryInterface $ownDesigns
     */
    public function __construct(
        private readonly EntryFactoryInterface $writtenEntries,
        private readonly TabFactoryInterface $writtenTabs,
        private readonly ColumnFactoryInterface $writtenColumns,
        private readonly BlockFactoryInterface $writtenBlocks,
        private readonly LinkFactoryInterface $writtenLinks,
        private readonly PictureFactoryInterface $writtenPictures,
        private readonly WrittenMenuFactoryInterface $menus,
        private readonly MenuDesignReader $designs,
        private readonly DesignFactoryInterface $ownDesigns
    ) {
    }

    /**
     * A written menu from its decoded document
     *
     * @param array<array-key,mixed> $document
     * @return WrittenMenuInterface
     * @throws InvalidDesignException When the stored Design is not one
     */
    public function menu(array $document): WrittenMenuInterface
    {
        return $this->menus->menu(
            $this->head($this->object($document, 'head') ?? []),
            $this->text($document, 'name'),
            $this->designs->read($this->object($document, 'design') ?? []),
            array_map($this->entry(...), $this->objects($document, 'bar'))
        );
    }

    /**
     * The head of a written menu
     *
     * @param array<array-key,mixed> $head
     * @return WrittenHeadInterface
     */
    private function head(array $head): WrittenHeadInterface
    {
        $rules = [];
        foreach ($this->object($head, 'rules') ?? [] as $partId => $rule) {
            if (is_string($rule)) {
                $rules[(string)$partId] = $rule;
            }
        }

        return $this->menus->head(
            $this->number($head, 'menu') ?? 0,
            $this->number($head, 'store') ?? 0,
            $this->text($head, 'code'),
            $this->text($head, 'rev'),
            $this->text($head, 'bar'),
            $this->text($head, 'subs'),
            $rules,
            $this->flag($head, 'pageRules'),
            $this->flag($head, 'submenus'),
            $this->texts($head['kinds'] ?? null),
            $this->texts($head['tags'] ?? null),
            $this->text($head, 'pictureLoading'),
            $this->text($head, 'submenuLoading'),
            $this->text($head, 'styles')
        );
    }

    /**
     * An entry and what opens under it
     *
     * @param array<array-key,mixed> $entry
     * @return WrittenEntryInterface
     */
    private function entry(array $entry): WrittenEntryInterface
    {
        $submenu = $this->object($entry, 'sub');

        return $this->writtenEntries->entry(
            $this->text($entry, 'key'),
            $this->text($entry, 'part'),
            $this->text($entry, 't'),
            $this->link($this->object($entry, 'link')),
            $submenu === null ? null : $this->submenu($submenu),
            $this->text($entry, 'badge'),
            $this->flag($entry, 'hl'),
            $this->number($entry, 'n'),
            $this->picture($this->object($entry, 'pic')),
            $this->text($entry, 'sw'),
            $this->screens($entry),
            $this->design($this->object($entry, 'ds'))
        );
    }

    /**
     * What opens under an entry
     *
     * @param array<array-key,mixed> $submenu
     * @return WrittenSubmenuInterface
     */
    private function submenu(array $submenu): WrittenSubmenuInterface
    {
        return $this->menus->submenu(
            $this->text($submenu, 'k'),
            $this->flag($submenu, 'full'),
            array_map($this->entry(...), $this->objects($submenu, 'entries')),
            array_map($this->column(...), $this->objects($submenu, 'cols')),
            array_map($this->tab(...), $this->objects($submenu, 'tabs'))
        );
    }

    /**
     * One tab of a tabbed submenu
     *
     * @param array<array-key,mixed> $tab
     * @return WrittenTabInterface
     */
    private function tab(array $tab): WrittenTabInterface
    {
        return $this->writtenTabs->tab(
            $this->text($tab, 'key'),
            $this->text($tab, 'part'),
            $this->text($tab, 't'),
            $this->link($this->object($tab, 'link')),
            $this->number($tab, 'n'),
            array_map($this->column(...), $this->objects($tab, 'cols'))
        );
    }

    /**
     * A column of a panel or a tab
     *
     * @param array<array-key,mixed> $column
     * @return WrittenColumnInterface
     */
    private function column(array $column): WrittenColumnInterface
    {
        $widths = [];
        foreach ($this->object($column, 'bw') ?? [] as $set => $screens) {
            foreach (is_array($screens) ? $screens : [] as $screen => $width) {
                if (is_int($width)) {
                    $widths[(string)$set][(string)$screen] = $width;
                }
            }
        }

        return $this->writtenColumns->column(
            $this->text($column, 'key'),
            $this->text($column, 'part'),
            $this->number($column, 'w') ?? 12,
            $widths,
            $this->screens($column),
            array_map($this->block(...), $this->objects($column, 'blocks')),
            $this->design($this->object($column, 'ds'))
        );
    }

    /**
     * A block of a column
     *
     * @param array<array-key,mixed> $block
     * @return WrittenBlockInterface
     */
    private function block(array $block): WrittenBlockInterface
    {
        $all = $this->object($block, 'all');

        return $this->writtenBlocks->block(
            $this->text($block, 'key'),
            $this->text($block, 'part'),
            $this->text($block, 'k'),
            $this->text($block, 't'),
            array_map($this->entry(...), $this->objects($block, 'entries')),
            $all === null ? null : $this->entry($all),
            $this->picture($this->object($block, 'pic')),
            $this->link($this->object($block, 'link')),
            $this->values($this->object($block, 'values') ?? []),
            $this->screens($block),
            $this->texts($block['tags'] ?? null),
            $this->design($this->object($block, 'ds'))
        );
    }

    /**
     * A part's own design
     *
     * @param array<array-key,mixed>|null $design
     * @return WrittenDesignInterface|null
     */
    private function design(?array $design): ?WrittenDesignInterface
    {
        if ($design === null) {
            return null;
        }
        $icon = $this->text($design, 'ic');
        $set = $this->text($design, 'set');

        return $this->ownDesigns->design(
            $this->designValues($this->object($design, 'v') ?? []),
            preg_match(IconSetInterface::NAME_PATTERN, $icon) === 1 ? $icon : '',
            $this->picture($this->object($design, 'pic')),
            $this->text($design, 'at') === WrittenDesignInterface::ICON_ABOVE
                ? WrittenDesignInterface::ICON_ABOVE
                : WrittenDesignInterface::ICON_BEFORE,
            preg_match(self::ICON_SET, $set) === 1 ? $set : ''
        );
    }

    /**
     * The values of a design a field could hold; a record is read one level deep and left out when it is empty
     *
     * @param array<array-key,mixed> $stored
     * @return array<string, int|bool|string|array<string, int|bool|string>>
     */
    private function designValues(array $stored): array
    {
        $scalars = $this->designRecord($stored);
        $values = [];
        foreach ($stored as $name => $value) {
            if (isset($scalars[$name])) {
                $values[(string)$name] = $scalars[$name];
                continue;
            }
            $named = preg_match(self::NAME, (string)$name) === 1;
            $record = $named && is_array($value) ? $this->designRecord($value) : [];
            if ($record !== []) {
                $values[(string)$name] = $record;
            }
        }

        return $values;
    }

    /**
     * The values of a design, or of one of its records, that are not records themselves
     *
     * @param array<array-key,mixed> $stored
     * @return array<string, int|bool|string>
     */
    private function designRecord(array $stored): array
    {
        $values = [];
        foreach ($stored as $name => $value) {
            if (!is_string($name) || preg_match(self::NAME, $name) !== 1) {
                continue;
            }
            if (is_int($value) || $value === true || (is_string($value) && preg_match(self::WORD, $value) === 1)) {
                $values[$name] = $value;
            }
        }

        return $values;
    }

    /**
     * Where something leads
     *
     * @param array<array-key,mixed>|null $link
     * @return WrittenLinkInterface|null
     */
    private function link(?array $link): ?WrittenLinkInterface
    {
        return $link === null
            ? null
            : $this->writtenLinks->link($this->text($link, 'u'), $this->flag($link, 'x'), $this->text($link, 'to'));
    }

    /**
     * A picture
     *
     * @param array<array-key,mixed>|null $picture
     * @return WrittenPictureInterface|null
     */
    private function picture(?array $picture): ?WrittenPictureInterface
    {
        return $picture === null ? null : $this->writtenPictures->picture(
            $this->text($picture, 'u'),
            $this->text($picture, 'u2'),
            $this->number($picture, 'w') ?? 0,
            $this->number($picture, 'h') ?? 0,
            $this->text($picture, 'alt')
        );
    }

    /**
     * What only a kind of block knows: texts, numbers, flags and lists of numbers or of texts
     *
     * @param array<array-key,mixed> $stored
     * @return array<string, string|int|bool|list<int>|list<string>>
     */
    private function values(array $stored): array
    {
        $values = [];
        foreach ($stored as $name => $value) {
            if (is_array($value) && array_is_list($value)) {
                $values[(string)$name] = $this->listOfOneType($value);
                continue;
            }
            if (is_string($value) || is_int($value) || is_bool($value)) {
                $values[(string)$name] = $value;
            }
        }

        return $values;
    }

    /**
     * A stored list of numbers or of texts; a list that is neither is read as its texts
     *
     * @param list<mixed> $list
     * @return list<int>|list<string>
     */
    private function listOfOneType(array $list): array
    {
        $numbers = array_values(array_filter($list, 'is_int'));

        return count($numbers) === count($list) ? $numbers : $this->texts($list);
    }

    /**
     * The screens something is not shown on: breakpoint set → breakpoints
     *
     * @param array<array-key,mixed> $stored the stored value that holds them under `hide`
     * @return array<string, list<string>>
     */
    private function screens(array $stored): array
    {
        $hidden = [];
        foreach ($this->object($stored, 'hide') ?? [] as $set => $screens) {
            $hidden[(string)$set] = $this->texts($screens);
        }

        return $hidden;
    }

    /**
     * A stored list of texts
     *
     * @param mixed $list
     * @return list<string>
     */
    private function texts(mixed $list): array
    {
        return is_array($list) ? array_values(array_filter($list, 'is_string')) : [];
    }

    /**
     * A stored object
     *
     * @param array<array-key,mixed> $stored
     * @param string $key
     * @return array<array-key, mixed>|null Null when it is absent
     */
    private function object(array $stored, string $key): ?array
    {
        $value = $stored[$key] ?? null;

        return is_array($value) ? $value : null;
    }

    /**
     * A stored list of objects
     *
     * @param array<array-key,mixed> $stored
     * @param string $key
     * @return list<array<array-key, mixed>>
     */
    private function objects(array $stored, string $key): array
    {
        $list = $stored[$key] ?? null;

        return is_array($list) ? array_values(array_filter($list, 'is_array')) : [];
    }

    /**
     * A stored text; '' when it is absent
     *
     * @param array<array-key,mixed> $stored
     * @param string $key
     * @return string
     */
    private function text(array $stored, string $key): string
    {
        $value = $stored[$key] ?? null;

        return is_string($value) ? $value : '';
    }

    /**
     * A stored number; null when it is absent
     *
     * @param array<array-key,mixed> $stored
     * @param string $key
     * @return int|null
     */
    private function number(array $stored, string $key): ?int
    {
        $value = $stored[$key] ?? null;

        return is_int($value) ? $value : null;
    }

    /**
     * A stored flag; false when it is absent
     *
     * @param array<array-key,mixed> $stored
     * @param string $key
     * @return bool
     */
    private function flag(array $stored, string $key): bool
    {
        return ($stored[$key] ?? false) === true;
    }
}
