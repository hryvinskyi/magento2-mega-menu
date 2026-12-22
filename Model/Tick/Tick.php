<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tick;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Cache\WriterPurger;
use Hryvinskyi\MegaMenu\Model\Written\DueWrittenMenusInterface;
use Magento\Framework\Lock\LockManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * What the every-minute pass does, in order, under a named lock
 *
 * 1. Retry outstanding cache purges before new writes can add more.
 * 2. The marks: when there are any, every menu is written once and the marks read are removed, unless a menu or a
 *    store view could not be written: then they stay for the next pass. Marks a request is following now are left
 *    to it.
 * 3. Apply each due publication once, then deliver pending announcements, including retries from earlier passes.
 * 4. Rewrite each menu whose next switch has come, except those handled by a publication announcement.
 * 5. The days display rules name: each written menu that names a day reached since its last check (a menu never
 *    checked counting as checked the day before) has its pages purged; then every one checked records the store's
 *    day.
 *
 * A pass that finds the lock held ends at once, so two passes never overlap and a pass that outlasts its minute is
 * followed by the next free one. An idle pass checks pending purges, marks, due publications, pending
 * announcements and due written menus. A step that fails is logged and the next one still runs.
 */
class Tick
{
    /**
     * The job code of the every-minute pass in the platform's cron schedule
     */
    public const JOB_CODE = 'hryvinskyi_mega_menu_tick';

    private const LOCK = 'hryvinskyi_mega_menu_tick';
    private const INSTANT = 'Y-m-d H:i:s';
    private const FAILED = 'A step of the mega menu\'s scheduled pass failed.';

    /**
     * @param LockManagerInterface $locks
     * @param StalePass $stale
     * @param DuePublishes $publishes
     * @param DueWrittenMenusInterface $store
     * @param StoreDays $days
     * @param DueSwitches $switches
     * @param RuleDayCheck $ruleDays
     * @param UtcClockInterface $clock
     * @param LoggerInterface $logger
     * @param WriterPurger|null $writerPurger
     */
    public function __construct(
        private readonly LockManagerInterface $locks,
        private readonly StalePass $stale,
        private readonly DuePublishes $publishes,
        private readonly DueWrittenMenusInterface $store,
        private readonly StoreDays $days,
        private readonly DueSwitches $switches,
        private readonly RuleDayCheck $ruleDays,
        private readonly UtcClockInterface $clock,
        private readonly LoggerInterface $logger,
        private readonly ?WriterPurger $writerPurger = null
    ) {
    }

    /**
     * Run one pass, unless another one runs
     *
     * @return void
     */
    public function run(): void
    {
        if (!$this->locks->lock(self::LOCK, 0)) {
            return;
        }
        try {
            $now = $this->clock->now()->format(self::INSTANT);
            $this->step('cache purges', function (): void {
                $this->writerPurger?->retry();
            });
            $this->step('marks', function (): void {
                $this->stale->run();
            });
            $published = [];
            $this->step('publishes', function () use ($now, &$published): void {
                $published = $this->publishes->apply($now);
            });
            $this->step('schedule', function () use ($now, $published): void {
                $today = $this->days->today();
                $due = $this->store->due($now, $today);
                if ($due === []) {
                    return;
                }
                $this->step('switches', function () use ($due, $published): void {
                    $this->switches->write($due, $published);
                });
                $this->step('rule days', function () use ($due, $today): void {
                    $this->ruleDays->check($due, $today);
                });
            });
        } finally {
            $this->locks->unlock(self::LOCK);
        }
    }

    /**
     * Run a step; a failure is logged, not thrown, so the steps after it still run
     *
     * @param string $name
     * @param callable():void $work
     * @return void
     */
    private function step(string $name, callable $work): void
    {
        try {
            $work();
        } catch (\Throwable $failure) {
            $this->logger->error(self::FAILED, ['step' => $name, 'exception' => $failure]);
        }
    }
}
