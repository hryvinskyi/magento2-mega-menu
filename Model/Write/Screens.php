<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;

/**
 * Reads a part's screens as a written menu carries them
 *
 * The tree keys both by breakpoint set, then by breakpoint: "not shown on" marks a breakpoint true, a width gives a
 * number of twelve. The tree parser has checked them, so a value of another type is passed over.
 */
class Screens
{
    /**
     * The screens a part is not shown on
     *
     * @param ValuesInterface $values
     * @param string $key
     * @return array<string, list<string>> breakpoint set → breakpoints
     */
    public function hidden(ValuesInterface $values, string $key): array
    {
        $hidden = [];
        foreach ($this->perSet($values, $key) as $set => $screens) {
            $names = array_keys(array_filter($screens, static fn (mixed $marked): bool => $marked === true));
            if ($names !== []) {
                $hidden[$set] = array_map('strval', $names);
            }
        }

        return $hidden;
    }

    /**
     * A part's widths per screen
     *
     * @param ValuesInterface $values
     * @param string $key
     * @return array<string, array<string, int>> breakpoint set → breakpoint → width of twelve
     */
    public function widths(ValuesInterface $values, string $key): array
    {
        $widths = [];
        foreach ($this->perSet($values, $key) as $set => $screens) {
            foreach ($screens as $screen => $width) {
                if (is_int($width)) {
                    $widths[$set][(string)$screen] = $width;
                }
            }
        }

        return $widths;
    }

    /**
     * A field keyed by breakpoint set, as stored
     *
     * @param ValuesInterface $values
     * @param string $key
     * @return array<string, array<array-key, mixed>>
     */
    private function perSet(ValuesInterface $values, string $key): array
    {
        $field = $values->toArray()[$key] ?? null;
        $sets = [];
        foreach (is_array($field) ? $field : [] as $set => $screens) {
            if (is_array($screens)) {
                $sets[(string)$set] = $screens;
            }
        }

        return $sets;
    }
}
