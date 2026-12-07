<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Write;

use Hryvinskyi\MegaMenu\Model\Write\PairLock;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\LockManagerFake;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuBeingWrittenException;
use PHPUnit\Framework\TestCase;

/**
 * Only one writer at a time writes one menu for one store view: each takes the named lock of that pair and holds it
 * while it works
 */
class PairLockTest extends TestCase
{
    private const MENU = 7;
    private const STORE = 1;
    private const LOCK = 'hryvinskyi_mega_menu_write_7_1';
    private const FAILURE = 'The database went away.';

    public function testTheLockOfThePairIsHeldWhileTheWorkRunsAndReleasedAfterIt(): void
    {
        $locks = new LockManagerFake();
        $work = static function () use ($locks): string {
            $locks->calls[] = 'the work';

            return 'written';
        };

        $answer = (new PairLock($locks))->whileWriting(self::MENU, self::STORE, $work);

        self::assertSame(
            ['written', ['lock ' . self::LOCK . ' 2', 'the work', 'unlock ' . self::LOCK]],
            [$answer, $locks->calls]
        );
    }

    public function testTheLockIsReleasedWhenTheWorkFails(): void
    {
        $locks = new LockManagerFake();
        $failed = null;

        try {
            (new PairLock($locks))->whileWriting(self::MENU, self::STORE, $this->failingWork(...));
        } catch (\RuntimeException $failure) {
            $failed = $failure->getMessage();
        }

        self::assertSame(
            [self::FAILURE, ['lock ' . self::LOCK . ' 2', 'unlock ' . self::LOCK]],
            [$failed, $locks->calls]
        );
    }

    /**
     * Work that fails the way a write of a menu can
     *
     * @return void
     */
    private function failingWork(): void
    {
        throw new \RuntimeException(self::FAILURE);
    }

    public function testWorkOnAPairAlreadyHeldByThisProcessRunsUnderTheLockItHasAndAsksForNoOther(): void
    {
        $locks = new LockManagerFake();
        $lock = new PairLock($locks);

        $answer = $lock->whileWriting(
            self::MENU,
            self::STORE,
            static fn (): string => $lock->whileWriting(self::MENU, self::STORE, static fn (): string => 'written once')
        );

        self::assertSame(
            ['written once', ['lock ' . self::LOCK . ' 2', 'unlock ' . self::LOCK]],
            [$answer, $locks->calls]
        );
    }

    public function testEachPairHasItsOwnLockSoOneMenuWaitsForNoOther(): void
    {
        $locks = new LockManagerFake();
        $lock = new PairLock($locks);

        $lock->whileWriting(
            self::MENU,
            self::STORE,
            static fn (): string => $lock->whileWriting(8, 2, static fn (): string => 'written')
        );

        self::assertSame(
            [
                'lock ' . self::LOCK . ' 2',
                'lock hryvinskyi_mega_menu_write_8_2 2',
                'unlock hryvinskyi_mega_menu_write_8_2',
                'unlock ' . self::LOCK,
            ],
            $locks->calls
        );
    }

    public function testAWriterThatDoesNotGetTheLockInTimeDoesNoWorkAndIsToldThePairIsBeingWritten(): void
    {
        $locks = new LockManagerFake(false);
        $ran = false;

        $this->expectException(MenuBeingWrittenException::class);

        try {
            (new PairLock($locks))->whileWriting(self::MENU, self::STORE, static function () use (&$ran): void {
                $ran = true;
            });
        } finally {
            self::assertSame([false, ['lock ' . self::LOCK . ' 2']], [$ran, $locks->calls]);
        }
    }
}
