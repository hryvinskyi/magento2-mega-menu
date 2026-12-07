<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Written;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Write\PairLock;
use Hryvinskyi\MegaMenu\Model\Written\FirstRequestWrite;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\LockManagerFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuWritingFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduleFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenStoreFake;
use Hryvinskyi\MegaMenuApi\Api\ScheduleInterface;
use PHPUnit\Framework\TestCase;

/**
 * A live menu asked for in a store view where it has no written menu is written then, by one request of the many
 * that find it missing
 */
class FirstRequestWriteTest extends TestCase
{
    private const MENU = 7;
    private const STORE = 1;
    private const LOCK = 'hryvinskyi_mega_menu_write_7_1';

    /**
     * @var WrittenStoreFake
     */
    private WrittenStoreFake $store;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->store = new WrittenStoreFake();
        $this->logger = new LoggerFake();
    }

    private function writeRow(int $menuId, int $storeId): void
    {
        $this->store->save(
            (new WrittenFactoryFake())
                ->head($menuId, $storeId, 'main-menu', 'rev', 'bar', 'subs', [], false, false, [], [], '', ''),
            '{}',
            [],
            null,
            '2026-12-01 10:00:00'
        );
    }

    private function firstWrite(LockManagerFake $locks, MenuWritingFake $writing, bool $live = true): FirstRequestWrite
    {
        $schedule = $this->createStub(ScheduleInterface::class);
        $schedule->method('liveAt')->willReturn($live ? ScheduleFixture::regular(1, 1, '2026-01-01 00:00:00') : null);
        $clock = $this->createStub(UtcClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable('2026-12-01 10:00:00', new \DateTimeZone('UTC')));

        return new FirstRequestWrite(
            $schedule,
            $clock,
            new PairLock($locks),
            $this->store,
            $writing,
            $this->logger
        );
    }

    public function testTheRequestThatGetsTheLockWritesTheMenuOnceAndAnswersItsHead(): void
    {
        $locks = new LockManagerFake();
        $writing = new MenuWritingFake($this->writeRow(...));

        $head = $this->firstWrite($locks, $writing)->headOf(self::MENU, self::STORE);

        self::assertSame(
            [
                'rev',
                [[
                    'menuId' => self::MENU,
                    'storeIds' => [self::STORE],
                    'reason' => 'first request',
                    'purgedAlready' => [],
                ]],
                ['lock ' . self::LOCK . ' 2', 'unlock ' . self::LOCK],
            ],
            [$head?->getRevision(), $writing->writes, $locks->calls]
        );
    }

    public function testARequestThatFindsTheMenuWrittenOnceItHasTheLockDoesNotWriteIt(): void
    {
        $locks = new LockManagerFake(true, fn () => $this->writeRow(self::MENU, self::STORE));
        $writing = new MenuWritingFake();

        $head = $this->firstWrite($locks, $writing)->headOf(self::MENU, self::STORE);

        self::assertSame(['rev', []], [$head?->getRevision(), $writing->writes]);
    }

    public function testARequestThatDoesNotGetTheLockInTimeAnswersNoHeadWritesNothingAndLogsNothing(): void
    {
        $writing = new MenuWritingFake();

        $head = $this->firstWrite(new LockManagerFake(false), $writing)->headOf(self::MENU, self::STORE);

        self::assertSame([null, [], []], [$head, $writing->writes, $this->logger->entries]);
    }

    public function testAMenuWithNothingLiveIsNotWrittenAndTakesNoLock(): void
    {
        $locks = new LockManagerFake();
        $writing = new MenuWritingFake();

        $head = $this->firstWrite($locks, $writing, false)->headOf(self::MENU, self::STORE);

        self::assertSame([null, [], []], [$head, $writing->writes, $locks->calls]);
    }

    public function testAWriteThatFailsIsLoggedOnceReleasesTheLockAndLeavesThePageWithoutTheMenu(): void
    {
        $failure = new \RuntimeException('The database went away.');
        $locks = new LockManagerFake();
        $writing = new MenuWritingFake(static function () use ($failure): void {
            throw $failure;
        });

        $head = $this->firstWrite($locks, $writing)->headOf(self::MENU, self::STORE);

        self::assertSame(
            [
                null,
                ['lock ' . self::LOCK . ' 2', 'unlock ' . self::LOCK],
                [[
                    'level' => 'error',
                    'context' => ['menu_id' => self::MENU, 'store_id' => self::STORE, 'exception' => $failure],
                ]],
            ],
            [
                $head,
                $locks->calls,
                array_map(
                    static fn (array $entry): array => ['level' => $entry['level'], 'context' => $entry['context']],
                    $this->logger->entries
                ),
            ]
        );
    }
}
