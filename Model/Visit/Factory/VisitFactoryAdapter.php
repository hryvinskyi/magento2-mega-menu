<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Visit\Factory;

use Hryvinskyi\Clock\Api\StoreClocksInterface;
use Hryvinskyi\MegaMenu\Model\Visit\VisitFactory;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;
use Hryvinskyi\MegaMenuApi\Api\VisitFactoryInterface;

/**
 * Delegates to the generated factory of the visit, dated by the clock of the visit's store view unless it is asked for
 * a day
 *
 * The date is the day in the store's calendar, never the server's or UTC's: a rule "from 1 December" starts at
 * midnight where the shop is. A visit asked for a day is of that day, whatever the clock says.
 */
class VisitFactoryAdapter implements VisitFactoryInterface
{
    /**
     * @param VisitFactory $visits
     * @param StoreClocksInterface $clocks
     */
    public function __construct(
        private readonly VisitFactory $visits,
        private readonly StoreClocksInterface $clocks
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forPage(
        int $storeId,
        int $customerGroupId,
        string $pageType,
        ?int $categoryId,
        ?string $cmsPage,
        ?string $date = null
    ): VisitInterface {
        return $this->visits->create()->withData(
            $storeId,
            $customerGroupId,
            $date ?? $this->today($storeId),
            true,
            $pageType,
            $categoryId,
            $cmsPage
        );
    }

    /**
     * @inheritDoc
     */
    public function forNoPage(int $storeId, int $customerGroupId, ?string $date = null): VisitInterface
    {
        return $this->visits->create()
            ->withData($storeId, $customerGroupId, $date ?? $this->today($storeId), false, '', null, null);
    }

    /**
     * The day it is in a store view's calendar
     *
     * @param int $storeId
     * @return string `Y-m-d`
     */
    private function today(int $storeId): string
    {
        return $this->clocks->forStore($storeId)->now()->format('Y-m-d');
    }
}
