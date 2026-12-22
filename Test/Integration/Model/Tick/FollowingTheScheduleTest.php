<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Tick;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Hryvinskyi\MegaMenuApi\Api\ScheduledWorkInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\PublishingScheduleInterface;
use Hryvinskyi\MegaMenu\Model\Cache\CachePurger;
use Hryvinskyi\MegaMenu\Model\Cache\CachePurgerInterface;
use Hryvinskyi\MegaMenu\Model\Cache\WriterPurger;
use Hryvinskyi\MegaMenu\Model\Menu\HeaderSlotsInterface;
use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Tick\DuePublishes;
use Hryvinskyi\MegaMenu\Model\Version\PublicationOutboxInterface;
use Hryvinskyi\MegaMenu\Model\Version\ScheduledGoingLive;
use Hryvinskyi\MegaMenu\Model\Written\WrittenDocumentsInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenMenuCodec;
use Hryvinskyi\MegaMenu\Model\Written\WrittenPlacesInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\RecordingEventManager;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\ScheduledJobs;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Cache\Type\Block;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

/**
 * The every-minute job follows the clock: a campaign's start and end, a publish set for a time, and the days display
 * rules name
 */
#[DbIsolation(true)]
class FollowingTheScheduleTest extends TestCase
{
    private const DEFAULT_STORE_VIEW = 1;
    private const CODE = 'mega-menu-schedule-test';
    private const CACHED_BAR = 'mega_menu_test_schedule_bar';
    private const CAMPAIGN = '[{"op":"set","id":"i_sale","t":{"*":"Black Friday"}}]';
    private const CAMPAIGN_STARTS = '2030-11-27 00:00:00';
    private const CAMPAIGN_ENDS = '2030-12-01 00:00:00';
    private const LOG = BP . '/var/log/mega_menu.log';
    private const TICK = 'hryvinskyi_mega_menu_tick';
    private const PUBLISH_AT = '2030-06-01 10:00:00';

    protected function tearDown(): void
    {
        ScheduledJobs::restoreClock();
        Objects::get(CacheInterface::class)->remove(self::CACHED_BAR);
    }

    public function testACampaignTakesOverWithinOneRunOfItsStartAndHandsBackWithinOneRunOfItsEnd(): void
    {
        $menu = $this->menu([self::DEFAULT_STORE_VIEW], ['i_home' => 'Home', 'i_sale' => 'Sale']);
        $this->campaign($menu);
        $this->publish($menu);
        $this->cacheTheBar($menu);

        ScheduledJobs::at('2030-11-27 00:00:30');
        ScheduledJobs::tick();
        $during = [$this->titles($menu, self::DEFAULT_STORE_VIEW), $this->cachedBar()];
        $this->cacheTheBar($menu);
        ScheduledJobs::at('2030-12-01 00:00:30');
        ScheduledJobs::tick();
        $after = [$this->titles($menu, self::DEFAULT_STORE_VIEW), $this->cachedBar()];

        self::assertSame(
            [[['Home', 'Black Friday'], false], [['Home', 'Sale'], false]],
            [$during, $after]
        );
    }

    public function testTheDayARuleNamesPurgesTheMenusPagesWithinOneRunAndADayNoRuleNamesPurgesNothing(): void
    {
        $menu = $this->menu([self::DEFAULT_STORE_VIEW], ['i_home' => 'Home'], [
            'id' => 'i_sale',
            'k' => 'item',
            't' => ['*' => 'Advent'],
            'link' => ['k' => 'none'],
            'cond' => [
                'type' => 'mega_menu/combine',
                'aggregator' => 'all',
                'conditions' => [['type' => 'date', 'attribute' => null, 'operator' => '>=', 'value' => '2030-12-01']],
            ],
        ]);
        $this->publish($menu);

        $purged = [];
        foreach (['2030-11-30 12:00:00', '2030-12-01 12:00:00', '2030-12-02 12:00:00'] as $instant) {
            $this->cacheTheBar($menu);
            ScheduledJobs::at($instant);
            ScheduledJobs::tick();
            $purged[$instant] = $this->cachedBar() === false;
        }

        self::assertSame(
            ['2030-11-30 12:00:00' => false, '2030-12-01 12:00:00' => true, '2030-12-02 12:00:00' => false],
            $purged
        );
    }

    #[
        Config('hryvinskyi_mega_menu/developer/log', '1'),
        DataFixtureBeforeTransaction(StoreFixture::class, as: 'second'),
    ]
    public function testAPublishAndACampaignsStartEachLogOneLineNamingTheMenuWhatHappenedAndTheTagsCleaned(): void
    {
        $second = $this->id('second');
        $menu = $this->menu([self::DEFAULT_STORE_VIEW, $second], ['i_home' => 'Home', 'i_sale' => 'Sale']);
        $this->campaign($menu);
        $logged = is_file(self::LOG) ? (int)filesize(self::LOG) : 0;

        $this->publish($menu);
        Menus::versions()->saveDraft($menu->getId(), Menus::content($this->tree(['i_home' => 'Welcome'])), 'admin');
        $this->publishAt($menu, '2031-01-01 00:00:00');
        ScheduledJobs::at('2030-11-27 00:00:30');
        ScheduledJobs::tick();

        $lines = $this->linesLoggedSince($logged);
        $tags = Objects::get(MenuCacheTagsInterface::class);
        $barTag = $tags->ofMenu($menu->getId());
        self::assertSame(
            [
                ['menu' => self::CODE, 'store_ids' => [self::DEFAULT_STORE_VIEW, $second], 'reason' => 'published'],
                ['menu' => self::CODE, 'store_ids' => [self::DEFAULT_STORE_VIEW, $second], 'reason' => 'switched'],
            ],
            array_map(
                static fn (array $line): array => array_intersect_key(
                    $line,
                    ['menu' => 0, 'store_ids' => 0, 'reason' => 0]
                ),
                $lines
            )
        );
        self::assertSame(
            [true, true],
            array_map(static fn (array $line): bool => in_array($barTag, (array)$line['tags'], true), $lines)
        );
        self::assertSame(
            [true, true],
            array_map(
                static fn (int $storeId): bool => in_array($tags->ofHeader($storeId), (array)$lines[0]['tags'], true),
                [self::DEFAULT_STORE_VIEW, $second]
            )
        );
    }

    #[
        Config('hryvinskyi_mega_menu/developer/log', '1'),
        DataFixtureBeforeTransaction(StoreFixture::class, as: 'second'),
    ]
    public function testAPublishSetForATimeGoesLiveOnceInTheFirstRunAfterItAndInEveryStoreViewItPlacesTheMenu(): void
    {
        $second = $this->id('second');
        $menu = $this->menu([self::DEFAULT_STORE_VIEW], ['i_home' => 'Home']);
        $this->publish($menu);
        Menus::versions()->saveDraft(
            $menu->getId(),
            Menus::content(
                $this->tree(['i_home' => 'Home', 'i_sale' => 'Sale']),
                null,
                Menus::placement(MenuInterface::PLACE_HEADER, [self::DEFAULT_STORE_VIEW, $second])
            ),
            'admin'
        );
        $this->publishAt($menu, self::PUBLISH_AT);
        $logged = is_file(self::LOG) ? (int)filesize(self::LOG) : 0;
        $header = Objects::get(HeaderPlacementInterface::class);

        ScheduledJobs::at('2030-06-01 09:59:30');
        ScheduledJobs::tick();
        $before = [$this->writtenStoreViews($menu), $header->menuIdOf($second), $this->linesLoggedSince($logged)];
        ScheduledJobs::at('2030-06-01 10:00:30');
        ScheduledJobs::tick();
        ScheduledJobs::at('2030-06-01 10:01:30');
        ScheduledJobs::tick();

        self::assertSame(
            [
                [[self::DEFAULT_STORE_VIEW], null, []],
                [
                    [self::DEFAULT_STORE_VIEW, $second],
                    $menu->getId(),
                    ['Home', 'Sale'],
                    [[
                        'menu' => self::CODE,
                        'store_ids' => [self::DEFAULT_STORE_VIEW, $second],
                        'reason' => 'published',
                    ]],
                    null,
                ],
            ],
            [
                $before,
                [
                    $this->writtenStoreViews($menu),
                    $header->menuIdOf($second),
                    $this->titles($menu, $second),
                    array_map(
                        static fn (array $line): array => array_intersect_key(
                            $line,
                            ['menu' => 0, 'store_ids' => 0, 'reason' => 0]
                        ),
                        $this->linesLoggedSince($logged)
                    ),
                    Objects::get(PublishingScheduleInterface::class)->pendingOf($menu->getId()),
                ],
            ]
        );
    }

    public function testAMenuNeverPublishedGoesLiveInTheFirstRunAfterThePublishSetForIt(): void
    {
        $menu = $this->menu([self::DEFAULT_STORE_VIEW], ['i_home' => 'Home']);
        $this->publishAt($menu, self::PUBLISH_AT);
        $header = Objects::get(HeaderPlacementInterface::class);

        ScheduledJobs::at('2030-06-01 09:59:30');
        ScheduledJobs::tick();
        $before = [$this->writtenStoreViews($menu), $header->menuIdOf(self::DEFAULT_STORE_VIEW) === $menu->getId()];
        ScheduledJobs::at('2030-06-01 10:00:30');
        ScheduledJobs::tick();

        self::assertSame(
            [[[], false], [[self::DEFAULT_STORE_VIEW], true, ['Home']]],
            [
                $before,
                [
                    $this->writtenStoreViews($menu),
                    $header->menuIdOf(self::DEFAULT_STORE_VIEW) === $menu->getId(),
                    $this->titles($menu, self::DEFAULT_STORE_VIEW),
                ],
            ]
        );
    }

    #[DbIsolation(false)]
    public function testAPublishIsToldOnceWhenItsHeaderPurgeFailsAndThePurgeAloneIsRepeated(): void
    {
        $header = Objects::get(HeaderPlacementInterface::class);
        $previous = $header->menuIdOf(self::DEFAULT_STORE_VIEW);
        $menu = Menus::stored(self::CODE, 'Main menu', [self::DEFAULT_STORE_VIEW], $this->tree(['i_home' => 'Home']));
        try {
            $this->publishAt($menu, self::PUBLISH_AT);
            $events = new RecordingEventManager(Objects::get(ManagerInterface::class));
            $purger = Objects::create(WriterPurger::class, [
                'purger' => Objects::create(CachePurger::class, ['eventManager' => $events]),
            ]);
            $this->announceThrough($events, $purger);
            $observed = [];
            $db = Objects::get(ResourceConnection::class)->getConnection();
            $events->listen('clean_cache_by_tags', static function () use ($events, $db, $header, &$observed): void {
                $observed[] = [$db->getTransactionLevel(), $header->menuIdOf(self::DEFAULT_STORE_VIEW)];
                if (count($events->cleanings()) === 1) {
                    throw new \RuntimeException('The first header purge failed.');
                }
            });

            Objects::create(DuePublishes::class)->apply(self::PUBLISH_AT);
            $told = $events->dataOf(LiveChanges::EVENT);
            Objects::get(HeaderSlotsInterface::class)->free($menu->getId(), [self::DEFAULT_STORE_VIEW]);
            $purger->retry();
            ScheduledJobs::at('2030-06-01 10:01:00');
            Objects::create(DuePublishes::class)->apply('2030-06-01 10:01:00');

            $tag = Objects::get(MenuCacheTagsInterface::class)->ofHeader(self::DEFAULT_STORE_VIEW);
            $event = ['menu_id' => $menu->getId(), 'reason' => 'published', 'store_ids' => [self::DEFAULT_STORE_VIEW]];
            self::assertSame([[$event], [$event]], [$told, $events->dataOf(LiveChanges::EVENT)]);
            self::assertSame([[$tag], [$tag]], $events->cleanings());
            self::assertSame([[0, $menu->getId()], [0, null]], $observed);
            self::assertNull($header->menuIdOf(self::DEFAULT_STORE_VIEW));
            self::assertSame(['Home'], $this->titles($menu, self::DEFAULT_STORE_VIEW));
        } finally {
            $this->objects()->removeSharedInstance(LiveChanges::class);
            Menus::deletion()->delete($menu->getId());
            if ($previous !== null) {
                Objects::get(HeaderSlotsInterface::class)->assign($previous, [self::DEFAULT_STORE_VIEW]);
            }
        }
    }

    #[DbIsolation(false), Config('hryvinskyi_mega_menu/versions/keep', 1)]
    public function testAnInterruptedPublicationSurvivesPruningAndRetriesAFailedDispatch(): void
    {
        $header = Objects::get(HeaderPlacementInterface::class);
        $previous = $header->menuIdOf(self::DEFAULT_STORE_VIEW);
        $menu = Menus::stored(self::CODE, 'Main menu', [self::DEFAULT_STORE_VIEW], $this->tree(['i_home' => 'Home']));
        try {
            $this->publishAt($menu, self::PUBLISH_AT);
            $events = $this->recordAnnouncements();
            $due = Menus::versionStore()->dueBy(self::PUBLISH_AT, $menu->getId())[0];
            $application = Objects::get(ScheduledGoingLive::class);
            $first = $application->apply($due, self::PUBLISH_AT);
            $duplicate = $application->apply($due, self::PUBLISH_AT);
            $beforeDelivery = $events->dataOf(LiveChanges::EVENT);
            $this->objects()->removeSharedInstance(PublicationOutboxInterface::class, true);
            $this->objects()->removeSharedInstance(LiveChanges::class);
            foreach (['New', 'Newest'] as $title) {
                $tree = $this->tree(['i_home' => $title]);
                Menus::versions()->saveDraft($menu->getId(), Menus::content($tree), 'admin');
                $this->publish($menu);
            }
            self::assertNull(Menus::versionStore()->find($due->getId()));
            $events = $this->recordAnnouncements();
            $events->listen(LiveChanges::EVENT, static function () use ($events): void {
                if (count($events->dataOf(LiveChanges::EVENT)) === 1) {
                    throw new \RuntimeException('The listener failed.');
                }
            });
            ScheduledJobs::at('2030-06-01 10:01:00');
            Objects::create(DuePublishes::class)->apply('2030-06-01 10:01:00');
            $attempts = count($events->dataOf(LiveChanges::EVENT));
            Objects::create(DuePublishes::class)->apply('2030-06-01 10:02:00');
            Objects::create(DuePublishes::class)->apply('2030-06-01 10:03:00');

            $event = ['menu_id' => $menu->getId(), 'reason' => 'published', 'store_ids' => [self::DEFAULT_STORE_VIEW]];
            self::assertSame([true, false, [], 1], [$first, $duplicate, $beforeDelivery, $attempts]);
            self::assertSame([$event, $event], $events->dataOf(LiveChanges::EVENT));
            self::assertSame(['Newest'], $this->titles($menu, self::DEFAULT_STORE_VIEW));
        } finally {
            $this->objects()->removeSharedInstance(LiveChanges::class);
            Menus::deletion()->delete($menu->getId());
            if ($previous !== null) {
                Objects::get(HeaderSlotsInterface::class)->assign($previous, [self::DEFAULT_STORE_VIEW]);
            }
        }
    }

    #[DbIsolation(false)]
    public function testTheHeaderAndAppliedTimeRollBackIfTheAnnouncementCannotBeStored(): void
    {
        $header = Objects::get(HeaderPlacementInterface::class);
        $previous = $header->menuIdOf(self::DEFAULT_STORE_VIEW);
        $menu = Menus::stored(self::CODE, 'Main menu', [self::DEFAULT_STORE_VIEW]);
        try {
            $this->publishAt($menu, self::PUBLISH_AT);
            $due = Menus::versionStore()->dueBy(self::PUBLISH_AT, $menu->getId())[0];
            $outbox = $this->createStub(PublicationOutboxInterface::class);
            $failure = new \RuntimeException('The announcement could not be stored.');
            $outbox->method('record')->willThrowException($failure);
            $application = Objects::create(ScheduledGoingLive::class, ['outbox' => $outbox]);
            try {
                $application->apply($due, self::PUBLISH_AT);
                self::fail('The header was assigned without a durable announcement.');
            } catch (\RuntimeException $exception) {
                self::assertSame($failure, $exception);
            }
            self::assertSame($previous, $header->menuIdOf(self::DEFAULT_STORE_VIEW));
            $waiting = Menus::versionStore()->dueBy(self::PUBLISH_AT, $menu->getId());
            self::assertSame($due->getId(), $waiting[0]->getId());
        } finally {
            Menus::deletion()->delete($menu->getId());
            if ($previous !== null) {
                Objects::get(HeaderSlotsInterface::class)->assign($previous, [self::DEFAULT_STORE_VIEW]);
            }
        }
    }

    private function recordAnnouncements(): RecordingEventManager
    {
        $events = new RecordingEventManager(Objects::get(ManagerInterface::class));
        $this->announceThrough($events, Objects::create(CachePurger::class, ['eventManager' => $events]));

        return $events;
    }

    /**
     * Has the publishes of this test announced through these events and purged by this purger, from their time on
     */
    private function announceThrough(RecordingEventManager $events, CachePurgerInterface $purger): void
    {
        $changes = Objects::create(LiveChanges::class, ['purger' => $purger, 'eventManager' => $events]);
        $this->objects()->addSharedInstance($changes, LiveChanges::class);
        ScheduledJobs::at(self::PUBLISH_AT);
    }

    private function objects(): ObjectManager
    {
        $objects = Bootstrap::getObjectManager();
        self::assertInstanceOf(ObjectManager::class, $objects);

        return $objects;
    }

    public function testTheLastRunIsWhenTheJobsLatestRunFinishedAndThereIsNoneBeforeItRan(): void
    {
        $resource = Objects::get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $table = $resource->getTableName('cron_schedule');
        $connection->delete($table, ['job_code = ?' => self::TICK]);
        $work = Objects::get(ScheduledWorkInterface::class);
        $before = $work->lastRunAt();

        foreach ([
            [self::TICK, 'success', '2030-01-01 10:00:05'],
            [self::TICK, 'success', '2030-01-01 10:01:04'],
            [self::TICK, 'running', null],
            ['hryvinskyi_mega_menu_nightly', 'success', '2030-01-01 10:05:00'],
        ] as [$job, $status, $finishedAt]) {
            $connection->insert($table, [
                'job_code' => $job,
                'status' => $status,
                'created_at' => '2030-01-01 09:59:00',
                'scheduled_at' => '2030-01-01 10:00:00',
                'executed_at' => '2030-01-01 10:00:01',
                'finished_at' => $finishedAt,
            ]);
        }

        self::assertSame([null, '2030-01-01 10:01:04'], [$before, $work->lastRunAt()]);
    }

    /**
     * A header menu of these store views whose draft is a bar of items that link nowhere
     *
     * @param list<int> $storeIds
     * @param array<string, string> $titles item id → title
     * @param array<string, mixed> ...$more further items, as stored
     */
    private function menu(array $storeIds, array $titles, array ...$more): MenuInterface
    {
        ScheduledJobs::forgetMarks();

        return Menus::stored(self::CODE, 'Main menu', $storeIds, $this->tree($titles, ...$more));
    }

    /**
     * A bar of items that link nowhere
     *
     * @param array<string, string> $titles item id → title
     * @param array<string, mixed> ...$more further items, as stored
     */
    private function tree(array $titles, array ...$more): TreeInterface
    {
        $kids = [];
        foreach ($titles as $id => $title) {
            $kids[] = ['id' => $id, 'k' => 'item', 't' => ['*' => $title], 'link' => ['k' => 'none']];
        }

        return Menus::parser()->parse((string)json_encode(['v' => 1, 'kids' => [...$kids, ...$more]]));
    }

    private function campaign(MenuInterface $menu): void
    {
        Menus::versionStore()->insertCampaign(
            $menu->getId(),
            'Black Friday',
            self::CAMPAIGN,
            self::CAMPAIGN_STARTS,
            self::CAMPAIGN_ENDS,
            '2026-01-01 00:00:00',
            'admin'
        );
    }

    private function publish(MenuInterface $menu): void
    {
        Objects::get(PublishingInterface::class)->publish($menu->getId(), 'admin');
    }

    private function publishAt(MenuInterface $menu, string $utc): void
    {
        Objects::get(PublishingScheduleInterface::class)->publishAt(
            $menu->getId(),
            new \DateTimeImmutable($utc, new \DateTimeZone('UTC')),
            'admin',
            ''
        );
    }

    /**
     * @return list<int>
     */
    private function writtenStoreViews(MenuInterface $menu): array
    {
        return Objects::get(WrittenPlacesInterface::class)->storeIdsOf($menu->getId());
    }

    /**
     * @return list<string>
     */
    private function titles(MenuInterface $menu, int $storeId): array
    {
        $document = Objects::get(WrittenDocumentsInterface::class)->document($menu->getId(), $storeId);
        self::assertNotNull($document);

        return array_map(
            static fn (WrittenEntryInterface $entry): string => $entry->getTitle(),
            Objects::get(WrittenMenuCodec::class)->decode($document)->getEntries()
        );
    }

    private function cacheTheBar(MenuInterface $menu): void
    {
        Objects::get(CacheInterface::class)->save(
            'kept',
            self::CACHED_BAR,
            [Objects::get(MenuCacheTagsInterface::class)->ofMenu($menu->getId()), Block::CACHE_TAG]
        );
    }

    /**
     * What the cache holds for the bar: the text saved, or false once it was purged
     */
    private function cachedBar(): mixed
    {
        return Objects::get(CacheInterface::class)->load(self::CACHED_BAR);
    }

    /**
     * The context of each line of the module's log about this test's menu, written after an offset of the file
     *
     * @return list<array<string, mixed>>
     */
    private function linesLoggedSince(int $offset): array
    {
        $text = (string)file_get_contents(self::LOG, false, null, $offset);
        $lines = [];
        foreach (explode("\n", $text) as $line) {
            if (preg_match('/Menu (?:published|switched|written) (\{.*\}) \[\]$/', $line, $found) !== 1) {
                continue;
            }
            $context = json_decode($found[1], true, 512, JSON_THROW_ON_ERROR);
            if (is_array($context) && ($context['menu'] ?? null) === self::CODE) {
                $lines[] = array_filter($context, 'is_string', ARRAY_FILTER_USE_KEY);
            }
        }

        return $lines;
    }

    private function id(string $fixture): int
    {
        $object = DataFixtureStorageManager::getStorage()->get($fixture);
        self::assertInstanceOf(AbstractModel::class, $object);
        $id = $object->getId();
        self::assertIsNumeric($id);

        return (int)$id;
    }
}
