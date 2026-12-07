<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\CategoryGroup;

/**
 * Compares two names the way the alphabet of a language orders them
 */
interface NameCollationInterface
{
    /**
     * Which of two names comes first in the alphabet of a locale, without regard to case, numbers by their value
     *
     * @param string $first
     * @param string $second
     * @param string $locale such as `uk_UA`; a locale the collation cannot read orders as the common root order
     * @return int below 0 when the first comes first, 0 when the alphabet does not tell them apart, above 0 otherwise
     */
    public function compare(string $first, string $second, string $locale): int;
}
