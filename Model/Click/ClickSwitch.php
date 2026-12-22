<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

use Hryvinskyi\Clock\Api\StoreClocksInterface;
use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Config\DecidingRow;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickSettingsInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickSwitchInterface;
use Magento\Framework\Exception\NoSuchEntityException;

class ClickSwitch implements ClickSwitchInterface
{
    /**
     * @param ClickSettingsInterface $settings
     * @param DecidingRow $row
     * @param UtcClockInterface $utc
     * @param StoreClocksInterface $clocks
     * @param array<DailyTotalsInterface> $totals
     */
    public function __construct(
        private readonly ClickSettingsInterface $settings,
        private readonly DecidingRow $row,
        private readonly UtcClockInterface $utc,
        private readonly StoreClocksInterface $clocks,
        private readonly array $totals
    ) {
    }

    /**
     * @inheritDoc
     */
    public function offSince(int $storeId): ?\DateTimeImmutable
    {
        try {
            $at = $this->settings->enabled($storeId)
                ? null
                : $this->row->writtenAt(ClickSettings::ENABLED, $storeId);
        } catch (NoSuchEntityException) {
            return null;
        }
        $off = $at === null ? false : $this->utc->now()->modify($at);

        return $off === false || $this->countedAfter($storeId, $off) ? null : $off;
    }

    /**
     * Check for a count that the switch cannot have let through.
     *
     * @param int $storeId
     * @param \DateTimeImmutable $off
     * @return bool
     */
    private function countedAfter(int $storeId, \DateTimeImmutable $off): bool
    {
        $day = $off->setTimezone($this->clocks->forStore($storeId)->now()->getTimezone())->format('Y-m-d');
        foreach ($this->totals as $totals) {
            $last = $totals->lastDay($storeId);
            if ($last !== null && $last > $day) {
                return true;
            }
        }

        return false;
    }
}
