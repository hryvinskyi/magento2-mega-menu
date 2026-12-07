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
use Hryvinskyi\MegaMenu\Model\Rule\RuleDateReached;
use Hryvinskyi\MegaMenu\Model\Tick\DueSwitches;
use Hryvinskyi\MegaMenu\Model\Tick\RuleDayCheck;
use Hryvinskyi\MegaMenu\Model\Tick\StalePass;
use Hryvinskyi\MegaMenu\Model\Tick\StoreDays;
use Hryvinskyi\MegaMenu\Model\Tick\Tick;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CachePurgerFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\LockManagerFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuWritingFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StaleMarksFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreClocksFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreViewsFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenStoreFake;
use PHPUnit\Framework\TestCase;

/**
 * The every-minute pass: the marks it finds bring one write of every menu, a mark made while it writes is left for
 * the next pass, and a pass with nothing marked and nothing due reads and writes nothing more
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

    protected function setUp(): void
    {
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

    public function testWithNothingMarkedAndNothingDueThePassReadsTheMarksAndTheDueRowsAndNothingElse(): void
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
            [['read'], ['due'], [], [], []],
            [$this->marks->calls, $this->store->calls, $writing->writes, $writing->everyReasons, $this->purger->purges]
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

    private function tick(MenuWritingFake $writing, ?LockManagerFake $locks = null): Tick
    {
        $clock = $this->createStub(UtcClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable(self::NOW, new \DateTimeZone('UTC')));
        $logger = $this->logger;

        return new Tick(
            $locks ?? new LockManagerFake(),
            new StalePass($this->marks, $writing, $logger),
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
