<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

/**
 * What the identifier of a menu looks like: worked out from its name, and fitted to the column with a tail
 *
 * An identifier holds lower-case letters, digits and single dashes between them, at most as long as the column that
 * keeps it. Which identifier a new menu takes is worked out from these two rules by the search for a free one.
 */
class MenuCode
{
    /**
     * The longest identifier the menu table keeps
     */
    public const MAX_LENGTH = 64;

    /**
     * The identifier of a name made of nothing an identifier can hold
     */
    private const FALLBACK = 'menu';

    /**
     * Work out the identifier of a name
     *
     * Letters are lower-cased; every run of anything other than a letter or a digit of the Latin alphabet, accented
     * letters and "&" included, becomes one dash; dashes at the ends are dropped.
     *
     * @param string $name
     * @return string
     */
    public function fromName(string $name): string
    {
        $identifier = $this->cut(trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-'));

        return $identifier === '' ? self::FALLBACK : $identifier;
    }

    /**
     * Get an identifier with a tail, the identifier shortened so that both fit the column
     *
     * @param string $identifier
     * @param string $tail '' for the identifier alone
     * @return string
     */
    public function withTail(string $identifier, string $tail): string
    {
        return rtrim(substr($identifier, 0, self::MAX_LENGTH - strlen($tail)), '-') . $tail;
    }

    /**
     * An identifier cut to the column, with no dash left at its end
     *
     * @param string $identifier
     * @return string
     */
    private function cut(string $identifier): string
    {
        return rtrim(substr($identifier, 0, self::MAX_LENGTH), '-');
    }
}
