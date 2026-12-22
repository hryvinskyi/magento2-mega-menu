<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Cache;

use Hryvinskyi\MegaMenu\Model\Cache\CachePurgerInterface;
use Hryvinskyi\MegaMenu\Model\Cache\PendingPurgesInterface;
use Hryvinskyi\MegaMenu\Model\Cache\WriterPurger;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\LoggerFake;
use PHPUnit\Framework\TestCase;

class WriterPurgerTest extends TestCase
{
    public function testOnlyTheFailedBatchIsKeptAndTheWriterReceivesTheOriginalFailure(): void
    {
        $tags = ['mgm_7', 'mgm_s_7', 'mgm_st_7', 'mgm_h_1'];
        $failure = new \RuntimeException('Page purge failed.');
        $purger = $this->createStub(CachePurgerInterface::class);
        $purger->method('purge')->willReturnCallback(static function (array $batch) use ($failure): void {
            if (in_array('mgm_7', $batch, true)) {
                throw $failure;
            }
        });
        $pending = $this->createMock(PendingPurgesInterface::class);
        $pending->expects(self::once())->method('record')->with($tags);
        $writer = new WriterPurger($purger, $pending, new LoggerFake());

        $writer->purge(['mgm_8']);
        try {
            $writer->purge($tags);
            self::fail('The failed purge was reported as successful.');
        } catch (\RuntimeException $exception) {
            self::assertSame($failure, $exception);
        }
    }

    public function testAStorageFailureIsLoggedWithoutMaskingThePurgeFailure(): void
    {
        $failure = new \RuntimeException('Page purge failed.');
        $storage = new \RuntimeException('Storage unavailable.');
        $purger = $this->createStub(CachePurgerInterface::class);
        $purger->method('purge')->willThrowException($failure);
        $pending = $this->createStub(PendingPurgesInterface::class);
        $pending->method('record')->willThrowException($storage);
        $logger = new LoggerFake();

        try {
            (new WriterPurger($purger, $pending, $logger))->purge(['mgm_7']);
            self::fail('The failed purge was reported as successful.');
        } catch (\RuntimeException $exception) {
            self::assertSame($failure, $exception);
        }
        self::assertSame($storage, $logger->entries[0]['context']['exception']);
        self::assertSame(['mgm_7'], $logger->entries[0]['context']['tags']);
    }

    public function testAFailedRetryStaysPendingOnceAndDoesNotBlockAnotherPurge(): void
    {
        $failure = new \RuntimeException('Page purge failed again.');
        $purger = $this->createStub(CachePurgerInterface::class);
        $attempts = [];
        $purger->method('purge')->willReturnCallback(
            static function (array $tags) use (&$attempts, $failure): void {
                $attempts[] = $tags;
                if ($tags === ['mgm_7']) {
                    throw $failure;
                }
            }
        );
        $pending = $this->createMock(PendingPurgesInterface::class);
        $pending->method('pending')->willReturn(['first' => ['mgm_7'], 'second' => ['mgm_st_8']]);
        $pending->expects(self::never())->method('record');
        $pending->expects(self::once())->method('acknowledge')->with('second');
        $logger = new LoggerFake();

        (new WriterPurger($purger, $pending, $logger))->retry();

        self::assertSame([['mgm_7'], ['mgm_st_8']], $attempts);
        self::assertSame($failure, $logger->entries[0]['context']['exception']);
    }
}
