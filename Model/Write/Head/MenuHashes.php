<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\Head;

use Hryvinskyi\MegaMenu\Model\Written\Document\DocumentWriter;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;

/**
 * The hashes that tell what of a written menu changed
 *
 * The bar's hash covers what a page prints of the bar alone: the menu's name, which a page prints as the accessible
 * name of the navigation, the menu's Design, and each entry of the bar with everything it carries — its key, title,
 * link, badge, highlight, count, picture, swatch, hidden screens — and the kind of its submenu, without what the
 * submenu holds. The submenus' hash covers every submenu of the bar, whole. The revision is a short hash of both.
 * Each is taken over the stored document's own form of the values, so a hash changes exactly when what is stored
 * changes.
 */
class MenuHashes
{
    private const ALGORITHM = 'sha1';
    private const REVISION_LENGTH = 12;
    private const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

    /**
     * @param DocumentWriter $document
     */
    public function __construct(private readonly DocumentWriter $document)
    {
    }

    /**
     * The hash of what a page prints of the bar alone
     *
     * @param string $name the menu's name
     * @param MenuDesignInterface $design
     * @param list<WrittenEntryInterface> $bar
     * @return string
     * @throws \JsonException When a text of the menu cannot be encoded
     */
    public function bar(string $name, MenuDesignInterface $design, array $bar): string
    {
        return $this->hash([
            $name,
            $design->toArray(),
            array_map(fn (WrittenEntryInterface $entry): array => $this->document->entry($entry, false), $bar),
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
                $submenus[$entry->getKey()] = $this->document->submenu($submenu);
            }
        }

        return $this->hash($submenus);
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
