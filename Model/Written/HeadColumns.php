<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;

/**
 * Turns the head of a written menu into the columns that keep it beside the document, and those columns back into a
 * head, so that a page reads the head without reading the menu
 *
 * The hashes have columns of their own; the display rules are a JSON object of part ID → stored rule; the rest of
 * the head is a JSON object of flags. A value missing from a stored row reads as its default.
 *
 * @phpstan-import-type Source from WrittenStorageInterface
 */
class HeadColumns
{
    private const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;
    private const PAGE_RULES = 'pageRules';
    private const SUBMENUS = 'submenus';
    private const KINDS = 'kinds';
    private const TAGS = 'tags';
    private const PICTURE_LOADING = 'pictureLoading';
    private const SUBMENU_LOADING = 'submenuLoading';

    /**
     * @param WrittenMenuFactoryInterface $menus
     * @param RowValues $values
     */
    public function __construct(
        private readonly WrittenMenuFactoryInterface $menus,
        private readonly RowValues $values
    ) {
    }

    /**
     * The columns that keep a head
     *
     * @param WrittenHeadInterface $head
     * @param Source $source
     * @return array<string, string>
     * @throws \JsonException When a display rule cannot be encoded
     */
    public function columns(WrittenHeadInterface $head, array $source): array
    {
        return [
            WrittenTable::REVISION => $head->getRevision(),
            WrittenTable::BAR_HASH => $head->getBarHash(),
            WrittenTable::SUBMENUS_HASH => $head->getSubmenusHash(),
            WrittenTable::STYLES_HASH => $head->getStylesHash(),
            WrittenTable::RULES => json_encode($head->getRules(), self::JSON_FLAGS),
            WrittenTable::FLAGS => $this->flags($head, $source),
        ];
    }

    /**
     * Keep the versions that supplied the content independent of the content hash.
     *
     * @param WrittenHeadInterface $head
     * @param Source $source
     * @return string
     */
    public function flags(WrittenHeadInterface $head, array $source): string
    {
        return json_encode([
            self::PAGE_RULES => $head->hasPageRules(),
            self::SUBMENUS => $head->hasSubmenus(),
            self::KINDS => $head->getBlockKinds(),
            self::TAGS => $head->getCacheTags(),
            self::PICTURE_LOADING => $head->getPictures(),
            self::SUBMENU_LOADING => $head->getSubmenus(),
            'source' => $source,
        ], self::JSON_FLAGS);
    }

    /**
     * The head a stored row keeps
     *
     * @param array<array-key,mixed> $row
     * @param int $menuId
     * @param int $storeId
     * @param string $code
     * @return WrittenHeadInterface
     */
    public function head(array $row, int $menuId, int $storeId, string $code): WrittenHeadInterface
    {
        $flags = $this->object($row, WrittenTable::FLAGS);

        return $this->menus->head(
            $menuId,
            $storeId,
            $code,
            $this->values->text($row, WrittenTable::REVISION),
            $this->values->text($row, WrittenTable::BAR_HASH),
            $this->values->text($row, WrittenTable::SUBMENUS_HASH),
            $this->rules($this->object($row, WrittenTable::RULES)),
            ($flags[self::PAGE_RULES] ?? false) === true,
            ($flags[self::SUBMENUS] ?? false) === true,
            $this->texts($flags[self::KINDS] ?? null),
            $this->texts($flags[self::TAGS] ?? null),
            $this->values->text($flags, self::PICTURE_LOADING),
            $this->values->text($flags, self::SUBMENU_LOADING),
            $this->values->text($row, WrittenTable::STYLES_HASH)
        );
    }

    /**
     * A JSON object kept in a column; empty when the column holds none
     *
     * @param array<array-key,mixed> $row
     * @param string $column
     * @return array<array-key, mixed>
     */
    private function object(array $row, string $column): array
    {
        $stored = $this->values->textOrNull($row, $column);
        if ($stored === null) {
            return [];
        }
        $decoded = json_decode($stored, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * The display rules of a stored object: part ID → stored rule
     *
     * @param array<array-key,mixed> $stored
     * @return array<string, string>
     */
    private function rules(array $stored): array
    {
        $rules = [];
        foreach ($stored as $partId => $rule) {
            if (is_string($rule)) {
                $rules[(string)$partId] = $rule;
            }
        }

        return $rules;
    }

    /**
     * The texts of a stored list
     *
     * @param mixed $stored
     * @return list<string>
     */
    private function texts(mixed $stored): array
    {
        return is_array($stored) ? array_values(array_filter($stored, 'is_string')) : [];
    }
}
