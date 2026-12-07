<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

/**
 * Whether a menu already has an identifier
 *
 * Asked about one identifier at a time, so that the answer holds for the identifier itself however it was worked
 * out. Whether an identifier can be taken is still the table's to say when a menu is stored: between this answer
 * and the insert another menu may take it.
 */
interface TakenCodesInterface
{
    /**
     * Whether a menu has this identifier
     *
     * @param string $code
     * @return bool
     */
    public function isTaken(string $code): bool;
}
