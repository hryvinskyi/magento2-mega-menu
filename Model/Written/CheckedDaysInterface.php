<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

/**
 * Keeps the store's day on which a written menu was last checked for the dates of its display rules
 */
interface CheckedDaysInterface
{
    /**
     * Record the store's day last checked for the dates of a written menu's display rules
     *
     * @param int $menuId
     * @param int $storeId
     * @param string $day `Y-m-d`
     * @return void
     */
    public function markChecked(int $menuId, int $storeId, string $day): void;
}
