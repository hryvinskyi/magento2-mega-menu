<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Adapter;

/**
 * Turns the words a person typed into the pattern a LIKE comparison takes
 *
 * The characters a LIKE pattern reads as wildcards are escaped, so a search for "50%" finds the thing whose name
 * holds those three characters rather than every thing whose name starts with "50". The escape is a backslash,
 * which is what a comparison takes unless the database is told otherwise.
 */
class LikeWords
{
    /**
     * @var list<string>
     */
    private const WILDCARDS = ['\\', '%', '_'];

    /**
     * @var list<string>
     */
    private const ESCAPED = ['\\\\', '\\%', '\\_'];

    /**
     * The pattern matching every value that holds the words somewhere inside it
     *
     * @param string $words
     * @return string
     */
    public function holding(string $words): string
    {
        return '%' . str_replace(self::WILDCARDS, self::ESCAPED, $words) . '%';
    }
}
