<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Catalogue\DefaultStoreViewInterface;
use Hryvinskyi\MegaMenu\Model\Suggestion\Answers;
use Hryvinskyi\MegaMenu\Model\Suggestion\Queue;
use Hryvinskyi\MegaMenu\Model\Suggestion\ReviewStore;
use Hryvinskyi\MegaMenu\Model\Suggestion\Snapshot;
use Hryvinskyi\MegaMenu\Model\Suggestion\Suggestions;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReviewTextFixture;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\SuggestionsInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @phpstan-import-type Review from SuggestionsInterface
 */
#[DbIsolation(true)]
class DraftEligibilityTest extends TestCase
{
    /** @return array<string,array{string}> */
    public static function actions(): array
    {
        return [
            'read' => ['read'],
            'preview' => ['preview'],
            'reject' => ['reject'],
            'accept' => ['accept'],
            'refresh' => ['refresh'],
        ];
    }

    #[DataProvider('actions')]
    public function testTheFormerDefaultCannotReadPreviewAnswerOrReplaceAnUnplacedReview(string $action): void
    {
        $menu = $this->unassignedDraft();
        $review = $this->ready($menu);
        $service = $this->afterDefaultChanged();
        $stamp = [$menu, 1, $review['generation'], $review['revision'], $review['baseKey']];
        $attempts = [
            'read' => fn () => $service->review($menu, 1),
            'preview' => fn () => $service->preview(...[...$stamp, 'short']),
            'reject' => fn () => $service->reject(...[...$stamp, 'other']),
            'accept' => fn () => $service->accept(...[...$stamp, ['short'], 'editor']),
            'refresh' => fn () => $service->refresh($menu, 1),
        ];
        try {
            $attempts[$action]();
            self::fail('The former default was allowed to ' . $action . '.');
        } catch (NoSuchEntityException $failure) {
            self::assertSame('This store view is unavailable.', $failure->getMessage());
        }
        self::assertSame($review, Objects::get(SuggestionsInterface::class)->review($menu, 1));
    }

    public function testBothCountsKeepAssignedViewsAndDropFormerDefaultsEvenAtTheSameRevision(): void
    {
        $service = $this->afterDefaultChanged();
        $before = $service->waitingEverywhere();
        $legacy = Menus::stored('inherited-view', 'Inherited', [1])->getId();
        $unplaced = Menus::stored('no-view', 'Unplaced')->getId();
        $removed = $this->unassignedDraft();
        $explicit = Menus::stored('saved-view', 'Placed')->getId();
        Menus::versions()->saveDraft($explicit, Menus::content(
            Menus::tree(),
            null,
            Menus::placement(MenuInterface::PLACE_MANUAL, [1])
        ), 'editor');
        foreach ([$legacy, $unplaced, $explicit, $removed] as $menu) {
            $this->ready($menu);
        }
        self::assertSame(2, Objects::get(SuggestionsInterface::class)->waiting($unplaced));
        self::assertSame(2, Objects::get(SuggestionsInterface::class)->waiting($removed));
        self::assertSame([2, 0, 2, 0, 4], [
            $service->waiting($legacy), $service->waiting($unplaced), $service->waiting($explicit),
            $service->waiting($removed), $service->waitingEverywhere() - $before,
        ]);
    }

    private function unassignedDraft(): int
    {
        $tree = Menus::tree(['bags']);
        $menu = Menus::stored('former-default', 'Unplaced', [1], $tree)->getId();
        Menus::versionStore()->insertRegular(
            $menu,
            1,
            Menus::parser()->print($tree),
            Menus::design(),
            '2000-01-01 00:00:00',
            '2000-01-01 00:00:00',
            'admin',
            ''
        );
        Menus::versions()->saveDraft($menu, Menus::content(
            $tree,
            null,
            Menus::placement(MenuInterface::PLACE_MANUAL, [])
        ), 'editor');
        return $menu;
    }

    private function afterDefaultChanged(): SuggestionsInterface
    {
        $defaults = $this->createStub(DefaultStoreViewInterface::class);
        $defaults->method('defaultStoreId')->willReturn(7);
        $snapshots = Objects::create(Snapshot::class, ['defaults' => $defaults]);
        return Objects::create(Suggestions::class, [
            'snapshots' => $snapshots,
            'reviews' => Objects::create(ReviewStore::class, ['defaults' => $defaults]),
            'queue' => Objects::create(Queue::class, ['snapshots' => $snapshots]),
            'answers' => Objects::create(Answers::class, ['snapshots' => $snapshots]),
        ]);
    }

    /** @return Review */
    private function ready(int $menu): array
    {
        $service = Objects::get(SuggestionsInterface::class);
        $service->refresh($menu, 1);
        $queue = Objects::get(Queue::class);
        $claim = $queue->claim($menu, 1);
        self::assertNotNull($claim);
        $pending = [];
        foreach (['short', 'other'] as $id) {
            $row = ReviewTextFixture::row(
                'title',
                'title',
                ['place' => 'bar', 'item' => ''],
                ['letters' => 10, 'longest' => 0, 'linked' => 0],
                current: 'Travel bags',
                proposed: 'Bags'
            );
            $row['item']['id'] = $id;
            $pending[] = $row;
        }
        $queue->finish($claim, [
            'askedAt' => null, 'failed' => false, 'signals' => $claim['job']['signals'], 'pending' => $pending,
        ]);
        return $service->review($menu, 1);
    }
}
