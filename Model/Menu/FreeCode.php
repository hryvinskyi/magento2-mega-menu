<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

/**
 * The first identifier no menu has, from an identifier a new menu starts from
 *
 * Every candidate is asked about by itself: an identifier that fills the column is shortened to make room for the
 * tail, so a candidate is no longer an identifier the one it started from begins with, and asking by that beginning
 * would propose an identifier a menu already has. Whoever stores the menu still handles the identifier being taken
 * between this answer and the insert.
 */
class FreeCode
{
    /**
     * @param MenuCode $codes What an identifier may look like
     * @param TakenCodesInterface $taken Which identifiers menus have
     */
    public function __construct(
        private readonly MenuCode $codes,
        private readonly TakenCodesInterface $taken
    ) {
    }

    /**
     * Get the first identifier no menu has, from an identifier and an optional suffix
     *
     * The identifier itself (`main-menu`, or `main-menu-copy` with the suffix `copy`), otherwise the same with `-2`,
     * `-3` and so on; the identifier is shortened so the whole stays within the column.
     *
     * @param string $identifier
     * @param string $suffix '' for none
     * @return string
     */
    public function nextFree(string $identifier, string $suffix = ''): string
    {
        $tail = $suffix === '' ? '' : '-' . $suffix;
        $candidate = $this->codes->withTail($identifier, $tail);
        $number = 1;
        while ($this->taken->isTaken($candidate)) {
            $number++;
            $candidate = $this->codes->withTail($identifier, $tail . '-' . $number);
        }

        return $candidate;
    }
}
