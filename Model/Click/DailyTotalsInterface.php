<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

/**
 * Totals kept by local day of a store view.
 */
interface DailyTotalsInterface
{
    /**
     * List the store views with retained totals.
     *
     * @return list<int>
     */
    public function stores(): array;

    /**
     * Find the last day of a store view with something counted, in any menu.
     *
     * @param int $storeId
     * @return string|null
     */
    public function lastDay(int $storeId): ?string;

    /**
     * Delete only days earlier than the local cutoff.
     *
     * @param int $storeId
     * @param string $day
     * @return void
     */
    public function removeBefore(int $storeId, string $day): void;
}
