<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tick;

use Hryvinskyi\Clock\Api\StoreClocksInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\ShopStoreViewsInterface;

/**
 * The day it is now in the calendar of each store view, the day display rules are answered for
 */
class StoreDays
{
    private const DAY = 'Y-m-d';

    /**
     * @param ShopStoreViewsInterface $storeViews
     * @param StoreClocksInterface $clocks
     */
    public function __construct(
        private readonly ShopStoreViewsInterface $storeViews,
        private readonly StoreClocksInterface $clocks
    ) {
    }

    /**
     * Get the day of every store view
     *
     * @return array<int, string> Store view → `Y-m-d`
     */
    public function today(): array
    {
        $days = [];
        foreach ($this->storeViews->all() as $storeId) {
            $days[$storeId] = $this->clocks->forStore($storeId)->now()->format(self::DAY);
        }

        return $days;
    }
}
