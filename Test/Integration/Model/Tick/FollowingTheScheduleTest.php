<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Tick;

use Hryvinskyi\MegaMenu\Model\Written\WrittenMenuCodec;
use Hryvinskyi\MegaMenu\Model\Written\WrittenDocumentsInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\ScheduledJobs;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Hryvinskyi\MegaMenuApi\Api\ScheduledWorkInterface;
use Magento\Framework\App\Cache\Type\Block;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The every-minute job follows the clock: a campaign's start and end, and the days display rules name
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

    protected function setUp(): void
    {
        ScheduledJobs::forgetMarks();
    }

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
        ScheduledJobs::at('2030-11-27 00:00:30');
        ScheduledJobs::tick();

        $lines = $this->linesLoggedSince($logged);
        $barTag = Objects::get(MenuCacheTagsInterface::class)->ofMenu($menu->getId());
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
        $kids = [];
        foreach ($titles as $id => $title) {
            $kids[] = ['id' => $id, 'k' => 'item', 't' => ['*' => $title], 'link' => ['k' => 'none']];
        }
        $tree = Menus::parser()->parse((string)json_encode(['v' => 1, 'kids' => [...$kids, ...$more]]));

        return Menus::stored(self::CODE, 'Main menu', $storeIds, $tree);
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
            if (preg_match('/Menu written (\{.*\}) \[\]$/', $line, $found) !== 1) {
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
