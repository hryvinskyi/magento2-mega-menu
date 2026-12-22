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
use Hryvinskyi\MegaMenu\Model\Reference\SwitchedOff\SwitchFollower;
use Hryvinskyi\MegaMenu\Model\Reference\SwitchedOff\SwitchedOffTable;
use Hryvinskyi\MegaMenu\Model\Stale\StaleMarksInterface;
use Hryvinskyi\MegaMenu\Model\Tick\DuePublishes;
use Hryvinskyi\MegaMenu\Model\Tick\DueSwitches;
use Hryvinskyi\MegaMenu\Model\Tick\FollowNow;
use Hryvinskyi\MegaMenu\Model\Tick\StalePass;
use Hryvinskyi\MegaMenu\Model\Tick\Tick;
use Hryvinskyi\MegaMenu\Model\Version\CurrentRegular;
use Hryvinskyi\MegaMenu\Model\Version\PublishTime;
use Hryvinskyi\MegaMenu\Model\Version\Publishing;
use Hryvinskyi\MegaMenu\Model\Version\ScheduledGoingLive;
use Hryvinskyi\MegaMenu\Model\Version\ScheduledPublishing;
use Hryvinskyi\MegaMenu\Model\Write\LiveChange\LiveChangeReactions;
use Hryvinskyi\MegaMenu\Model\Write\LiveChange\WriteServedStoreViews;
use Hryvinskyi\MegaMenu\Model\Write\MenuWriter;
use Hryvinskyi\MegaMenu\Model\Write\PairWriter;
use Hryvinskyi\MegaMenu\Observer\FollowLiveChange;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;

/**
 * The module's scheduled jobs run the way cron runs them, on the time a test set
 *
 * The services that read the time hold the clock they were built with, and the test application keeps one instance
 * of each for every test of the process; the every-minute job is therefore built again, with its writer, each time it
 * runs, so that it reads the clock the test set. So is the way a change the job announces reaches the writer: a
 * publish set for a time is written by the listener of the announcement, not by the job itself.
 */
class ScheduledJobs
{
    private const BUILT_WITH_A_CLOCK = [
        FollowChanges::class,
        FollowNow::class,
        Tick::class,
        StalePass::class,
        DueSwitches::class,
        DuePublishes::class,
        CurrentRegular::class,
        Publishing::class,
        PublishTime::class,
        ScheduledGoingLive::class,
        ScheduledPublishing::class,
        FollowLiveChange::class,
        LiveChangeReactions::class,
        WriteServedStoreViews::class,
        MenuWriter::class,
        PairWriter::class,
        SwitchedOffTable::class,
        SwitchFollower::class,
        'Hryvinskyi\MegaMenu\Observer\FollowSwitchingCategory',
        'Hryvinskyi\MegaMenu\Observer\FollowSwitchingPage',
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
        self::forgetBuiltWithAClock();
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
     * Follow what this request changed the way the admin does once it answered a person's save; no job runs
     *
     * @return void
     */
    public static function afterAnAdminSave(): void
    {
        self::forgetBuiltWithAClock();
        Objects::get(FollowNow::class)->run();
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
        self::forgetBuiltWithAClock();
    }

    /**
     * Put back the clock the application had before the first time a test set, and the services built with it
     *
     * @return void
     */
    public static function restoreClock(): void
    {
        foreach (array_reverse(self::$clocks) as $clock) {
            $clock->restore();
        }
        self::$clocks = [];
        self::forgetBuiltWithAClock();
    }

    /**
     * Drop the services that hold a clock, so the next one asked for is built with the clock in place now
     *
     * @return void
     */
    private static function forgetBuiltWithAClock(): void
    {
        $objects = self::objects();
        foreach (self::BUILT_WITH_A_CLOCK as $type) {
            $objects->removeSharedInstance($type);
        }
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
