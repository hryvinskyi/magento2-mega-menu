<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Catalogue\DefaultStoreViewInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\ShopStoreViewsInterface;
use Hryvinskyi\MegaMenu\Model\Suggestion\Candidates;
use Hryvinskyi\MegaMenu\Model\Suggestion\Nightly;
use Hryvinskyi\MegaMenu\Model\Suggestion\Queue;
use Hryvinskyi\MegaMenu\Model\Suggestion\ReviewStore;
use Hryvinskyi\MegaMenu\Model\Suggestion\Snapshot;
use Hryvinskyi\MegaMenu\Model\Suggestion\Suggestions;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReviewTextFixture;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\SuggestionsInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * @phpstan-import-type Pending from Candidates
 */
#[DbIsolation(true)]
class ReviewStoresTest extends TestCase
{
    public function testNightlyQueuesTheNewDraftPlacementAndTheDefaultForAnUnplacedMenu(): void
    {
        $menu = $this->placedDraft();
        $unplaced = Menus::stored('unplaced-review', 'Unplaced');
        $menus = $this->createStub(MenuRepositoryInterface::class);
        $menus->method('getList')->willReturn([$menu, $unplaced]);
        Objects::create(Nightly::class, [
            'menus' => $menus, 'stores' => $this->createStub(ShopStoreViewsInterface::class),
        ])->execute();
        $service = Objects::get(SuggestionsInterface::class);
        self::assertSame(['queued', 'queued'], [
            $service->review($menu->getId(), 1)['state'], $service->review($unplaced->getId(), 1)['state'],
        ]);
    }

    public function testAnExplicitRequestUsesTheDraftEvenWhenThePublishedMenuHasNoViews(): void
    {
        $menu = $this->placedDraft();
        $defaults = $this->createStub(DefaultStoreViewInterface::class);
        $defaults->method('defaultStoreId')->willThrowException(new \LogicException('Unexpected fallback'));
        $service = Objects::create(Suggestions::class, [
            'defaults' => $defaults, 'snapshots' => Objects::create(Snapshot::class, ['defaults' => $defaults]),
        ]);
        $service->request($menu->getId());
        self::assertSame('queued', $service->review($menu->getId(), 1)['state']);
    }

    public function testAnInactiveViewCannotBeRefreshed(): void
    {
        $menu = Menus::stored('inactive-request', 'Request', [1])->getId();
        $this->deactivate();
        $this->expectException(NoSuchEntityException::class);
        Objects::get(SuggestionsInterface::class)->refresh($menu, 1);
    }

    public function testAnInactiveViewCannotBeReviewed(): void
    {
        $menu = Menus::stored('inactive-review', 'Review', [1])->getId();
        $this->deactivate();
        $this->expectException(NoSuchEntityException::class);
        Objects::get(SuggestionsInterface::class)->review($menu, 1);
    }

    public function testAnAssignedButDisabledViewIsNotAnUnplacedMenu(): void
    {
        $menu = Menus::stored('inactive-placement', 'Placement', [1])->getId();
        $this->deactivate();
        $this->expectException(NoSuchEntityException::class);
        Objects::get(SuggestionsInterface::class)->request($menu);
    }

    public function testDisablingTheViewWhileAWorkerRunsRetiresItsClaim(): void
    {
        $menu = Menus::stored('inactive-finish', 'Finish', [1])->getId();
        Objects::get(SuggestionsInterface::class)->request($menu);
        $queue = Objects::get(Queue::class);
        $claim = $queue->claim($menu, 1);
        self::assertNotNull($claim);
        $this->deactivate();
        $queue->finish($claim, null);
        self::assertSame('stale', Objects::get(ReviewStore::class)->read($menu, 1)['state']);
    }

    public function testAJobWhoseViewWasDisabledIsRetiredWithoutGeneration(): void
    {
        $menu = Menus::stored('inactive-job', 'Job', [1])->getId();
        Objects::get(SuggestionsInterface::class)->request($menu);
        $this->deactivate();
        $claim = Objects::get(Queue::class)->claim($menu, 1);
        self::assertSame([true, 'stale'], [
            $claim === null, Objects::get(ReviewStore::class)->read($menu, 1)['state'],
        ]);
    }

    public function testASuggestionNoSentenceCanBeMadeForIsNeitherShownNorCounted(): void
    {
        $menu = Menus::stored('unsaid-count', 'Count', [1])->getId();
        $this->offer($menu, [$this->shorterTitle(), ReviewTextFixture::row('clicks', 'move', ['item' => 'Journal'])]);
        $service = Objects::get(SuggestionsInterface::class);
        self::assertSame([1, 1], [count($service->review($menu, 1)['items']), $service->waiting($menu, 1)]);
    }

    public function testDisabledViewsLeaveBothWaitingCounts(): void
    {
        $menu = Menus::stored('inactive-count', 'Count', [1])->getId();
        $service = Objects::get(SuggestionsInterface::class);
        $this->offer($menu, [$this->shorterTitle()]);
        self::assertCount(1, $service->review($menu, 1)['items']);
        $before = $service->waitingEverywhere();
        $this->deactivate();
        self::assertSame([0, true], [$service->waiting($menu), $service->waitingEverywhere() < $before]);
    }

    private function placedDraft(): MenuInterface
    {
        $menu = Menus::stored('placed-draft', 'Placement');
        Menus::versionStore()->insertRegular(
            $menu->getId(),
            1,
            Menus::parser()->print(Menus::tree()),
            Menus::design(),
            '2000-01-01 00:00:00',
            '2000-01-01 00:00:00',
            'admin',
            ''
        );
        Menus::versions()->saveDraft($menu->getId(), Menus::content(
            Menus::tree(),
            null,
            Menus::placement(MenuInterface::PLACE_MANUAL, [1])
        ), 'editor');
        return Menus::repository()->get($menu->getId());
    }

    private function deactivate(): void
    {
        $resource = Objects::get(ResourceConnection::class);
        $resource->getConnection()->update($resource->getTableName('store'), ['is_active' => 0], ['store_id = ?' => 1]);
    }

    /**
     * Finish a review of the first store view with suggestions
     *
     * @param int $menu
     * @param list<Pending> $pending
     * @return void
     */
    private function offer(int $menu, array $pending): void
    {
        Objects::get(SuggestionsInterface::class)->request($menu);
        $queue = Objects::get(Queue::class);
        $claim = $queue->claim($menu, 1);
        self::assertNotNull($claim);
        $queue->finish($claim, ['askedAt' => null, 'failed' => false, 'signals' => $claim['job']['signals'],
            'pending' => $pending]);
    }

    /**
     * @return Pending
     */
    private function shorterTitle(): array
    {
        return ReviewTextFixture::row(
            'title',
            'title',
            ['place' => 'bar', 'item' => ''],
            ['letters' => 10, 'longest' => 0, 'linked' => 0],
            current: 'Travel bags',
            proposed: 'Bags'
        );
    }
}
