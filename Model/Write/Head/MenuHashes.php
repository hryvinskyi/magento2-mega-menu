<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\Head;

use Hryvinskyi\MegaMenu\Model\Menu\MenuDesign;
use Hryvinskyi\MegaMenu\Model\Written\Document\DocumentWriter;
use Hryvinskyi\MegaMenu\Model\Written\WrittenParts;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;

/**
 * The hashes that tell what of a written menu changed
 *
 * The bar's hash covers what a page prints of the bar alone: the menu's name, which labels the navigation of a menu
 * placed by hand, the menu's Design but its accent, whether the menu has a stylesheet, and each entry of the
 * bar with everything it carries — its key, title, link, badge, highlight, count, picture, swatch, hidden screens,
 * the icon or picture beside its title — and the kind of its submenu, without what the submenu holds. The
 * submenus' hash covers every submenu of the bar, whole. Neither covers a style value — the accent, the values of a
 * part's own design, a swatch that is a colour: those are printed by the menu's stylesheet, whose hash covers them
 * alone. The revision is a short hash of the bar's and the submenus' hashes. Each is taken over the stored
 * document's own form of the values, so a hash changes exactly when what is stored changes.
 */
class MenuHashes
{
    private const ALGORITHM = 'sha1';
    private const REVISION_LENGTH = 12;
    private const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

    /**
     * @param DocumentWriter $document
     * @param WrittenParts $parts
     */
    public function __construct(
        private readonly DocumentWriter $document,
        private readonly WrittenParts $parts
    ) {
    }

    /**
     * The hash of what a page prints of the bar alone
     *
     * @param string $name the menu's name
     * @param MenuDesignInterface $design
     * @param list<WrittenEntryInterface> $bar
     * @param bool $styled whether the menu has a stylesheet, as a styles hash that is not empty says
     * @return string
     * @throws \JsonException When a text of the menu cannot be encoded
     */
    public function bar(string $name, MenuDesignInterface $design, array $bar, bool $styled): string
    {
        return $this->hash([
            $name,
            array_diff_key($design->toArray(), [MenuDesign::ACCENT => true]),
            $styled,
            array_map(fn (WrittenEntryInterface $entry): array => $this->document->entry($entry, false, false), $bar),
        ]);
    }

    /**
     * The hash of every submenu of the bar
     *
     * @param list<WrittenEntryInterface> $bar
     * @return string
     * @throws \JsonException When a text of the menu cannot be encoded
     */
    public function submenus(array $bar): string
    {
        $submenus = [];
        foreach ($bar as $entry) {
            $submenu = $entry->getSubmenu();
            if ($submenu !== null) {
                $submenus[$entry->getKey()] = $this->document->submenu($submenu, false);
            }
        }

        return $this->hash($submenus);
    }

    /**
     * The hash of what the menu's stylesheet prints; empty when there is nothing to print
     *
     * There is nothing to print when the Design has no accent, no part has values of its own design and no swatch is
     * a colour.
     *
     * @param MenuDesignInterface $design
     * @param list<WrittenEntryInterface> $bar
     * @return string
     * @throws \JsonException When a value cannot be encoded
     */
    public function styles(MenuDesignInterface $design, array $bar): string
    {
        $styles = $this->parts->styles($bar);
        $accent = $design->getAccent();
        if ($accent === '' && $styles['parts'] === [] && $styles['swatches'] === []) {
            return '';
        }

        return $this->hash([$accent, $styles]);
    }

    /**
     * A short hash of the bar's hash and the submenus' hash
     *
     * @param string $barHash
     * @param string $submenusHash
     * @return string
     */
    public function revision(string $barHash, string $submenusHash): string
    {
        return substr(hash(self::ALGORITHM, $barHash . ':' . $submenusHash), 0, self::REVISION_LENGTH);
    }

    /**
     * The hash of a value in its stored form
     *
     * @param array<array-key,mixed> $value
     * @return string
     * @throws \JsonException
     */
    private function hash(array $value): string
    {
        return hash(self::ALGORITHM, json_encode($value, self::JSON_FLAGS));
    }
}
