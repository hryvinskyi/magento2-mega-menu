<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Suggestion\FirstDraftState;
use Hryvinskyi\MegaMenu\Model\Suggestion\Queue;
use Hryvinskyi\MegaMenu\Model\Suggestion\ReviewStore;
use Hryvinskyi\MegaMenu\Model\Suggestion\Snapshot;
use Hryvinskyi\MegaMenu\Model\Suggestion\Structure;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\FirstDraftStateInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Where the proposal asked for as a menu's first draft stands, from the review stored for each store view of the draft
 */
class FirstDraftStateTest extends TestCase
{
    private const MENU = 7;
    private const REVISION = 3;
    private const BASE = 'draft';
    private const PENDING = [['item' => ['id' => 'starter']]];
    private const IDLE = ['state' => 'idle', 'initial' => false, 'revision' => 0, 'baseKey' => '', 'pending' => []];

    /**
     * @return array<string, array{array<int, array<string, mixed>>, string}> The review of each store view
     */
    public static function reviews(): array
    {
        $asked = ['initial' => true, 'revision' => self::REVISION, 'baseKey' => self::BASE, 'pending' => []];

        return [
            'nothing was asked' => [[], FirstDraftStateInterface::NONE],
            'on its way to the model' => [[1 => ['state' => 'queued'] + $asked], FirstDraftStateInterface::ASKED],
            'the model is working' => [[1 => ['state' => 'running'] + $asked], FirstDraftStateInterface::ASKED],
            'waiting to be reviewed' => [
                [1 => ['state' => 'ready', 'pending' => self::PENDING] + $asked],
                FirstDraftStateInterface::READY,
            ],
            'reviewed to the end' => [[1 => ['state' => 'ready'] + $asked], FirstDraftStateInterface::NONE],
            'failed' => [[1 => ['state' => 'failed'] + $asked], FirstDraftStateInterface::FAILED],
            'a later review of the menu is no first draft' => [
                [1 => ['state' => 'queued', 'initial' => false] + $asked],
                FirstDraftStateInterface::NONE,
            ],
            'asked for a draft that was edited since' => [
                [1 => ['state' => 'failed', 'revision' => self::REVISION - 1] + $asked],
                FirstDraftStateInterface::NONE,
            ],
            'still on its way for one of two store views' => [
                [1 => ['state' => 'failed'] + $asked, 2 => ['state' => 'running'] + $asked],
                FirstDraftStateInterface::ASKED,
            ],
            'waiting for one store view and failed for the other' => [
                [1 => ['state' => 'failed'] + $asked, 2 => ['state' => 'ready', 'pending' => self::PENDING] + $asked],
                FirstDraftStateInterface::READY,
            ],
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $jobs
     * @param string $state
     * @return void
     */
    #[DataProvider('reviews')]
    public function testTheFirstDraftIsOnItsWayWaitsFailedOrWasNeverAskedFor(array $jobs, string $state): void
    {
        $reviews = $this->createStub(ReviewStore::class);
        $reviews->method('read')->willReturnCallback(
            static fn (int $menu, int $store): array => $jobs[$store] ?? self::IDLE
        );
        $snapshots = $this->createStub(Snapshot::class);
        $snapshots->method('storesOf')->willReturn([1, 2]);
        $snapshots->method('read')->willReturn(['revision' => self::REVISION, 'baseKey' => self::BASE]);
        $queue = new Queue(
            $reviews,
            $snapshots,
            $this->createStub(UtcClockInterface::class),
            $this->createStub(Structure::class)
        );

        self::assertSame($state, (new FirstDraftState($reviews, $snapshots, $queue))->of(self::MENU));
    }
}
