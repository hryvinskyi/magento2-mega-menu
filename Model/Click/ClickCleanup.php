<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

use Hryvinskyi\Clock\Api\StoreClocksInterface;

/** Remove expired days even for stores where counting has stopped. */
class ClickCleanup
{
    /**
     * @param array<DailyTotalsInterface> $totals
     * @param ClickSettings $settings
     * @param ClickRetention $retention
     * @param StoreClocksInterface $clocks
     */
    public function __construct(
        private readonly array $totals,
        private readonly ClickSettings $settings,
        private readonly ClickRetention $retention,
        private readonly StoreClocksInterface $clocks
    ) {
    }

    /**
     * Purge expired daily totals by store view.
     *
     * @return void
     */
    public function execute(): void
    {
        $months = $this->settings->keepMonths();
        foreach ($this->totals as $totals) {
            foreach ($totals->stores() as $storeId) {
                $day = $this->retention->keepFrom($this->clocks->forStore($storeId)->now(), $months);
                if ($day !== null) {
                    $totals->removeBefore($storeId, $day);
                }
            }
        }
    }
}
