<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

use Hryvinskyi\Clock\Api\StoreClocksInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\FlagManager;

/**
 * The night of the address check: when it begins, once for each day of the admin's time zone, and whether a run left
 * addresses for the next one
 *
 * Its methods are called while the check's lock is held. A night is marked as begun before the first request and
 * goes on only when a run says that it left something, so a worker that stopped in the middle asks nothing twice.
 */
class AddressRun
{
    private const START = 'hryvinskyi_mega_menu/catalog/check_external_time';
    private const DAY = 'hryvinskyi_mega_menu_address_day';
    private const LEFT_SINCE = 'hryvinskyi_mega_menu_address_left_since';

    /**
     * @param StoreClocksInterface $clocks
     * @param ScopeConfigInterface $config
     * @param FlagManager $flags
     * @param AddressSchedule $schedule
     */
    public function __construct(
        private readonly StoreClocksInterface $clocks,
        private readonly ScopeConfigInterface $config,
        private readonly FlagManager $flags,
        private readonly AddressSchedule $schedule
    ) {
    }

    /**
     * Take the work of the night: a new night when one is due, else what the last run left of the night begun
     *
     * @param string $instant The instant now, in UTC
     * @return string|null The instant the night began at, in UTC; null when there is nothing to do now
     */
    public function claim(string $instant): ?string
    {
        $left = $this->flags->getFlagData(self::LEFT_SINCE);
        if ($left !== null) {
            $this->flags->deleteFlag(self::LEFT_SINCE);
        }
        if ($this->begins()) {
            return $instant;
        }

        return is_string($left) ? $left : null;
    }

    /**
     * Leave the addresses not asked yet to the next run
     *
     * @param string $began The instant the night began at, as `claim()` gave it
     * @return void
     */
    public function leave(string $began): void
    {
        $this->flags->saveFlag(self::LEFT_SINCE, $began);
    }

    /**
     * Whether a night begins now, which marks its day as begun
     *
     * @return bool
     */
    private function begins(): bool
    {
        $now = $this->clocks->forStore(0)->now();
        $start = $this->config->getValue(self::START);
        $day = $this->flags->getFlagData(self::DAY);

        return is_string($start)
            && ($day === null || is_string($day))
            && $this->schedule->due($now, $start, $day)
            && $this->flags->saveFlag(self::DAY, $now->format('Y-m-d'));
    }
}
