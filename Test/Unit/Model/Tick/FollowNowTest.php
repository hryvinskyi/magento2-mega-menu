<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Tick;

use Hryvinskyi\CategoryAvailability\Api\RequestRecountInterface;
use Hryvinskyi\MegaMenu\Model\Cache\WriterPurger;
use Hryvinskyi\MegaMenu\Model\Tick\FollowNow;
use Hryvinskyi\MegaMenu\Model\Tick\StalePass;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\LockManagerFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuWritingFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StaleMarksFake;
use PHPUnit\Framework\TestCase;

/**
 * Following a person's change without the scheduled jobs: one write covers everything the change marked, a write
 * another request already made for it is not made again, and nothing that fails on the way goes further than the log
 */
class FollowNowTest extends TestCase
{
    /**
     * @var StaleMarksFake
     */
    private StaleMarksFake $marks;

    /**
     * @var MenuWritingFake
     */
    private MenuWritingFake $writing;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->marks = new StaleMarksFake();
        $this->writing = new MenuWritingFake();
        $this->logger = new LoggerFake();
    }

    public function testACategoryTheChangeEmptiedIsFollowedByTheSameWriteAsTheChangeItself(): void
    {
        $this->marks->mark('catalogue');

        $this->follow(function (): void {
            $this->marks->mark('availability');
        })->run();

        self::assertSame([['catalogue'], []], [$this->writing->everyReasons, $this->marks->marks]);
    }

    public function testAWriteAnotherRequestMadeForTheChangeWhileThisOneWaitedIsNotMadeAgain(): void
    {
        $this->marks->mark('catalogue');

        $this->follow(null, new LockManagerFake(true, function (): void {
            $this->marks->marks = [];
        }))->run();

        self::assertSame([], $this->writing->everyReasons);
    }

    public function testWhileAnotherWriteLastsLongerThanThisOneWaitsTheMarksAreLeftForIt(): void
    {
        $this->marks->mark('catalogue');

        $this->follow(null, new LockManagerFake(false))->run();

        self::assertSame([[], ['catalogue' => 1]], [$this->writing->everyReasons, $this->marks->marks]);
    }

    public function testACountThatFailsIsLoggedAndTheMenusStillFollowTheChange(): void
    {
        $this->marks->mark('catalogue');
        $failure = new \RuntimeException('An index is locked.');

        $this->follow(static fn () => throw $failure)->run();

        self::assertSame(
            [['catalogue'], [$failure]],
            [$this->writing->everyReasons, array_column(array_column($this->logger->entries, 'context'), 'exception')]
        );
    }

    /**
     * @param (\Closure(): void)|null $count What counting the availability again does
     * @param LockManagerFake|null $locks
     */
    private function follow(?\Closure $count = null, ?LockManagerFake $locks = null): FollowNow
    {
        $recount = $this->createStub(RequestRecountInterface::class);
        $recount->method('recount')->willReturnCallback($count ?? static function (): void {
        });

        return new FollowNow(
            $this->createStub(WriterPurger::class),
            $recount,
            new StalePass($this->marks, $this->writing, $locks ?? new LockManagerFake(), $this->logger),
            $this->logger
        );
    }
}
