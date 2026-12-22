<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Tick;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Cache\MenuCacheTags;
use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Rule\RuleDateReached;
use Hryvinskyi\MegaMenu\Model\Tick\DuePublishes;
use Hryvinskyi\MegaMenu\Model\Tick\DueSwitches;
use Hryvinskyi\MegaMenu\Model\Tick\RuleDayCheck;
use Hryvinskyi\MegaMenu\Model\Tick\StalePass;
use Hryvinskyi\MegaMenu\Model\Tick\StoreDays;
use Hryvinskyi\MegaMenu\Model\Tick\Tick;
use Hryvinskyi\MegaMenu\Model\Version\PublicationOutboxInterface;
use Hryvinskyi\MegaMenu\Model\Version\ScheduledGoingLive;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CachePurgerFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\LockManagerFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuWritingFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduleFixture as S;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduledStoreFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StaleMarksFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreClocksFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreViewsFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenStoreFake;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use PHPUnit\Framework\TestCase;

/**
 * The every-minute pass: the marks it finds bring one write of every menu, a mark made while it writes is left for
 * the next pass, a menu whose scheduled publish went live in the pass is not written again for its switch, and a pass
 * with nothing marked and nothing due reads and writes nothing more
 */
class TickTest extends TestCase
{
    private const NOW = '2026-12-04 10:00:00';
    private const TODAY = '2026-12-04';

    /**
     * @var StaleMarksFake
     */
    private StaleMarksFake $marks;

    /**
     * @var WrittenStoreFake
     */
    private WrittenStoreFake $store;

    /**
     * @var CachePurgerFake
     */
    private CachePurgerFake $purger;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    /**
     * @var ScheduledStoreFake
     */
    private ScheduledStoreFake $scheduled;

    protected function setUp(): void
    {
        $this->scheduled = new ScheduledStoreFake();
        $this->marks = new StaleMarksFake();
        $this->store = new WrittenStoreFake();
        $this->purger = new CachePurgerFake();
        $this->logger = new LoggerFake();
    }

    public function testMarksOfManyChangesBringOneWriteOfEveryMenuAndAreAllTakenAway(): void
    {
        $this->marks->mark('catalogue');
        $this->marks->mark('catalogue');
        $this->marks->mark('availability');
        $this->marks->mark('nightly');
        $writing = new MenuWritingFake();

        $this->tick($writing)->run();

        self::assertSame([['catalogue'], []], [$writing->everyReasons, $this->marks->marks]);
    }

    public function testAPassInWhichAWriteFailedLogsTheFailureAndLeavesTheMarksForTheNextPass(): void
    {
        $this->marks->mark('catalogue');
        $failure = new \RuntimeException('The database went away.');
        $writing = new MenuWritingFake(null, static function (?callable $onFailure) use ($failure): void {
            self::assertNotNull($onFailure, 'The pass hands the writer nobody to tell of a failure.');
            $onFailure(8, 2, $failure);
        });

        $this->tick($writing)->run();

        self::assertSame(
            [
                ['catalogue' => 1],
                [['error', ['menu_id' => 8, 'store_id' => 2, 'exception' => $failure]]],
            ],
            [
                $this->marks->marks,
                array_map(
                    static fn (array $entry): array => [$entry['level'], $entry['context']],
                    $this->logger->entries
                ),
            ]
        );
    }

    public function testAMarkMadeWhileThePassWritesIsLeftForTheNextPass(): void
    {
        $this->marks->mark('catalogue');
        $marks = $this->marks;
        $writing = new MenuWritingFake(null, static function () use ($marks): void {
            $marks->mark('catalogue');
        });

        $this->tick($writing)->run();

        self::assertSame(['catalogue' => 2], $this->marks->marks);
    }

    public function testAMenuWhoseScheduledPublishWentLiveInThePassIsNotWrittenAgainForItsSwitch(): void
    {
        $this->switchDue(7);
        $this->switchDue(9);
        $this->scheduled = new ScheduledStoreFake([S::regular(301, 4, '2026-12-04 09:59:00', 7)]);
        $writing = new MenuWritingFake();

        $this->tick($writing, null, $this->goingLive(static fn (): bool => true))->run();

        self::assertSame([[9, 'switched']], $this->menusWritten($writing));
    }

    public function testAScheduledPublishThatFailsToGoLiveIsLoggedTheOthersGoLiveAndItsMenuStillFollowsItsSwitch(): void
    {
        $this->switchDue(7);
        $this->switchDue(9);
        $this->scheduled = new ScheduledStoreFake([
            S::regular(301, 4, '2026-12-04 09:58:00', 7),
            S::regular(302, 2, '2026-12-04 09:59:00', 9),
        ]);
        $failure = new \RuntimeException('The database went away.');
        $writing = new MenuWritingFake();

        $this->tick(
            $writing,
            null,
            $this->goingLive(static fn (VersionInterface $due): bool => $due->getMenuId() === 7 ? throw $failure : true)
        )->run();

        self::assertSame(
            [
                [[7, 'switched']],
                [['error', ['menu_id' => 7, 'version_id' => 301, 'exception' => $failure]]],
            ],
            [
                $this->menusWritten($writing),
                array_map(
                    static fn (array $entry): array => [$entry['level'], $entry['context']],
                    $this->logger->entries
                ),
            ]
        );
    }

    public function testAFailedAnnouncementLeavesOnlyItsOwnRetryAndNeitherMenuIsWrittenAgainForItsSwitch(): void
    {
        $this->switchDue(7);
        $this->switchDue(9);
        $this->switchDue(11);
        $writing = new MenuWritingFake();
        $outbox = $this->createStub(PublicationOutboxInterface::class);
        $outbox->method('pending')->willReturn([
            301 => ['menuId' => 7, 'storeIds' => [1]],
            302 => ['menuId' => 9, 'storeIds' => []],
        ]);
        $delivered = [];
        $outbox->method('acknowledge')->willReturnCallback(static function (int $id) use (&$delivered): void {
            $delivered[] = $id;
        });
        $changes = $this->createStub(LiveChanges::class);
        $attempts = [];
        $changes->method('announce')->willReturnCallback(
            static function (int $id, string $reason, array $stores) use (&$attempts): void {
                $attempts[] = [$id, $reason, $stores];
                if ($id === 7) {
                    throw new \RuntimeException('The listener failed.');
                }
            }
        );

        $this->tick($writing, outbox: $outbox, changes: $changes)->run();

        self::assertSame([[7, 'published', [1]], [9, 'published', []]], $attempts);
        self::assertSame([302], $delivered);
        self::assertSame([[11, 'switched']], $this->menusWritten($writing));
    }

    public function testWithNothingMarkedOrDueThePassReadsTheMarksTheDuePublishesAndTheDueRowsAndNothingElse(): void
    {
        $this->store->save(
            (new WrittenFactoryFake())
                ->head(7, F::STORE, 'main-menu', 'rev', 'bar', 'subs', [], false, false, [], [], '', ''),
            '{}',
            ['2026-12-01'],
            '2026-12-24 00:00:00',
            '2026-12-01 10:00:00'
        );
        $this->store->markChecked(7, F::STORE, self::TODAY);
        $this->store->calls = [];
        $writing = new MenuWritingFake();

        $this->tick($writing)->run();

        self::assertSame(
            [['read'], ['due'], ['due'], [], [], []],
            [
                $this->marks->calls,
                $this->scheduled->calls,
                $this->store->calls,
                $writing->writes,
                $writing->everyReasons,
                $this->purger->purges,
            ]
        );
    }

    public function testAPassThatFindsAnotherPassRunningEndsWithoutReadingAnything(): void
    {
        $this->marks->mark('catalogue');
        $this->marks->calls = [];
        $writing = new MenuWritingFake();

        $this->tick($writing, new LockManagerFake(false))->run();

        self::assertSame(
            [[], [], []],
            [$this->marks->calls, $this->store->calls, $writing->everyReasons]
        );
    }

    /**
     * A written menu of the default store view whose next change has come, and whose display rules name no day
     */
    private function switchDue(int $menuId): void
    {
        $this->store->save(
            (new WrittenFactoryFake())
                ->head($menuId, F::STORE, 'menu-' . $menuId, 'rev', 'bar', 'subs', [], false, false, [], [], '', ''),
            '{}',
            [],
            '2026-12-04 09:59:00',
            '2026-12-01 10:00:00'
        );
    }

    /**
     * What making a scheduled publish go live answers for each one due
     *
     * @param \Closure(VersionInterface): bool $answer
     */
    private function goingLive(\Closure $answer): ScheduledGoingLive
    {
        $goingLive = $this->createStub(ScheduledGoingLive::class);
        $goingLive->method('apply')->willReturnCallback(
            static fn (VersionInterface $due, string $now): bool => $answer($due)
        );

        return $goingLive;
    }

    /**
     * @return list<array{int, string}> The menu and the reason of each write of one menu, in order
     */
    private function menusWritten(MenuWritingFake $writing): array
    {
        return array_map(static fn (array $write): array => [$write['menuId'], $write['reason']], $writing->writes);
    }

    private function tick(
        MenuWritingFake $writing,
        ?LockManagerFake $locks = null,
        ?ScheduledGoingLive $goingLive = null,
        ?PublicationOutboxInterface $outbox = null,
        ?LiveChanges $changes = null
    ): Tick {
        $clock = $this->createStub(UtcClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable(self::NOW, new \DateTimeZone('UTC')));
        $logger = $this->logger;

        return new Tick(
            $locks ?? new LockManagerFake(),
            new StalePass($this->marks, $writing, new LockManagerFake(), $logger),
            new DuePublishes(
                $this->scheduled,
                $goingLive ?? $this->goingLive(static fn (): bool => false),
                $logger,
                $outbox ?? $this->createStub(PublicationOutboxInterface::class),
                $changes ?? $this->createStub(LiveChanges::class)
            ),
            $this->store,
            new StoreDays(
                new StoreViewsFake(),
                new StoreClocksFake(new \DateTimeImmutable(self::NOW, new \DateTimeZone('UTC')))
            ),
            new DueSwitches($writing, $logger),
            new RuleDayCheck($this->store, $this->purger, new MenuCacheTags(), new RuleDateReached()),
            $clock,
            $logger
        );
    }
}
