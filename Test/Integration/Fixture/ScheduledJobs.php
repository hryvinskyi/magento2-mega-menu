<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Fixture;

use Hryvinskyi\CategoryAvailability\Cron\RefreshQueued;
use Hryvinskyi\Clock\Test\Integration\Fixture\FixedUtcTime;
use Hryvinskyi\MegaMenu\Cron\FollowChanges;
use Hryvinskyi\MegaMenu\Cron\MarkNightlyRefresh;
use Hryvinskyi\MegaMenu\Model\Stale\StaleMarksInterface;
use Hryvinskyi\MegaMenu\Model\Tick\DueSwitches;
use Hryvinskyi\MegaMenu\Model\Tick\StalePass;
use Hryvinskyi\MegaMenu\Model\Tick\Tick;
use Hryvinskyi\MegaMenu\Model\Write\MenuWriter;
use Hryvinskyi\MegaMenu\Model\Write\PairWriter;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;

/**
 * The module's scheduled jobs run the way cron runs them, on the time a test set
 *
 * The services that read the time hold the clock they were built with, and the test application keeps one instance
 * of each for every test of the process; the every-minute job is therefore built again, with its writer, each time it
 * runs, so that it reads the clock the test set.
 */
class ScheduledJobs
{
    private const BUILT_WITH_A_CLOCK = [
        FollowChanges::class,
        Tick::class,
        StalePass::class,
        DueSwitches::class,
        MenuWriter::class,
        PairWriter::class,
    ];

    /**
     * @var list<FixedUtcTime>
     */
    private static array $clocks = [];

    /**
     * Run the every-minute job once
     *
     * @return void
     */
    public static function tick(): void
    {
        $objects = self::objects();
        foreach (self::BUILT_WITH_A_CLOCK as $type) {
            $objects->removeSharedInstance($type);
        }
        Objects::get(FollowChanges::class)->execute();
    }

    /**
     * Run the nightly job once
     *
     * @return void
     */
    public static function nightly(): void
    {
        Objects::get(MarkNightlyRefresh::class)->execute();
    }

    /**
     * Run the every-minute job of category availability once
     *
     * @return void
     */
    public static function availability(): void
    {
        Objects::get(RefreshQueued::class)->execute();
    }

    /**
     * Run the job of category availability and then the module's every-minute job, twice: what a change of the
     * catalogue may wait for
     *
     * @return void
     */
    public static function twoRuns(): void
    {
        for ($run = 0; $run < 2; $run++) {
            self::availability();
            self::tick();
        }
    }

    /**
     * Set the time of the application until the clocks are restored
     *
     * @param string $utc `Y-m-d H:i:s`
     * @return void
     */
    public static function at(string $utc): void
    {
        self::$clocks[] = FixedUtcTime::setTo($utc);
    }

    /**
     * Put back the clock the application had before the first time a test set
     *
     * @return void
     */
    public static function restoreClock(): void
    {
        foreach (array_reverse(self::$clocks) as $clock) {
            $clock->restore();
        }
        self::$clocks = [];
    }

    /**
     * The reasons the written menus are stale now, with their counters
     *
     * @return array<string, int>
     */
    public static function marks(): array
    {
        return Objects::get(StaleMarksInterface::class)->read();
    }

    /**
     * Take every mark away
     *
     * @return void
     */
    public static function forgetMarks(): void
    {
        $resource = Objects::get(ResourceConnection::class);
        $resource->getConnection()->delete($resource->getTableName('hryvinskyi_mega_menu_stale'));
    }

    /**
     * @return ObjectManager
     */
    private static function objects(): ObjectManager
    {
        $objects = Bootstrap::getObjectManager();
        if (!$objects instanceof ObjectManager) {
            throw new \LogicException('The test application has no test object manager.');
        }

        return $objects;
    }
}
