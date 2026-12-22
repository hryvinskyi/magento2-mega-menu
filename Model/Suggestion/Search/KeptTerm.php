<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Search;

/**
 * The term a search is counted under, and the searches nothing is kept of
 *
 * A search can hold what a person never meant for a shop's statistics: an address, a telephone or an order number.
 * Such a search leaves no trace, and neither does one too short or too long to be a word for goods.
 */
class KeptTerm
{
    private const SHORTEST = 2;

    /** Of four bytes each, as many letters as a key column of 255 bytes holds. */
    private const LONGEST = 63;

    /** An "@", five digits in a row, or a character that is not seen; the two that join letters in words are. */
    private const REFUSED = '/@|\p{Nd}{5}|[^\P{C}\x{200C}\x{200D}]/u';

    /**
     * Get one spelling for the searches that read the same
     *
     * @param string $search As it was typed
     * @return string|null Null when nothing of the search is kept
     */
    public function of(string $search): ?string
    {
        $composed = normalizer_normalize($search);
        $term = $composed === false ? '' : mb_strtolower(trim((string)preg_replace('/\s+/u', ' ', $composed)));
        $length = mb_strlen($term);

        return $length < self::SHORTEST || $length > self::LONGEST || preg_match(self::REFUSED, $term) !== 0
            ? null
            : $term;
    }
}
