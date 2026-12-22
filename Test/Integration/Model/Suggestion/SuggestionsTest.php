<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Storage\TransactionInterface;
use Hryvinskyi\MegaMenu\Model\Suggestion\Generation;
use Hryvinskyi\MegaMenu\Model\Suggestion\Panels;
use Hryvinskyi\MegaMenu\Model\Suggestion\Queue;
use Hryvinskyi\MegaMenu\Model\Suggestion\SignalsInterface;
use Hryvinskyi\MegaMenu\Model\Suggestion\Worker;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\EvidenceFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\UtcClockFake;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\StaleDraftException;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderPoolInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\SuggestionsInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\WaitingSuggestionsInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeChangesInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * @phpstan-import-type Review from SuggestionsInterface
 */
class SuggestionsTest extends TestCase
{
    /** @var int */
    private int $menu;
    /** @var SuggestionsInterface */
    private SuggestionsInterface $service;

    protected function setUp(): void
    {
        $this->service = Objects::get(SuggestionsInterface::class);
        $tree = Menus::parser()->parse('{"v":1,"kids":[
            {"id":"a","k":"item","t":{"*":"Bags"},"link":{"k":"none"},"sub":"mega","kids":[
              {"id":"col","k":"col","w":12,"kids":[{"id":"block","k":"cats","root":{"k":"root"}}]}]},
            {"id":"b","k":"item","t":{"*":"Other"},"link":{"k":"none"}}]}');
        $this->menu = Menus::stored('suggest-' . bin2hex(random_bytes(6)), 'Sample', [1], $tree)->getId();
        Menus::versions()->saveDraft($this->menu, Menus::content(
            $tree,
            Menus::design(['hl' => '#7a4b1f']),
            Menus::placement(MenuInterface::PLACE_MANUAL, [1])
        ), 'editor');
    }

    protected function tearDown(): void
    {
        if (isset($this->menu)) {
            Menus::deletion()->delete($this->menu);
        }
    }

    #[DbIsolation(true)]
    public function testTheRequestCoalescesAndTheShopRunsWithoutAModel(): void
    {
        $this->service->request($this->menu);
        $first = $this->review();
        $this->service->refresh($this->menu, 1);
        self::assertSame(['queued', $first['generation']], [$first['state'], $this->review()['generation']]);
        Objects::get(Worker::class)->process($this->menu, 1);
        $ready = $this->review();
        self::assertSame(['ready', null, $first['revision']], [$ready['state'], $ready['askedAt'], $ready['revision']]);
        self::assertNotSame('', $ready['signals']['from']);
    }

    #[DbIsolation(true)]
    public function testOnlyTheReplacementOfAnExpiredClaimCanFinish(): void
    {
        $this->service->request($this->menu);
        $old = Objects::create(Queue::class, ['clock' => new UtcClockFake('2026-01-01 01:00:00')]);
        $next = Objects::create(Queue::class, ['clock' => new UtcClockFake('2026-01-01 02:00:00')]);
        $expired = $old->claim($this->menu, 1);
        self::assertNotNull($expired);
        self::assertNull($old->claim($this->menu, 1));
        self::assertNotNull($next->claim($this->menu, 1));
        $next->finish($expired, null);
        self::assertSame('running', $this->review()['state']);
    }

    #[DbIsolation(true)]
    public function testAJobForAnEarlierDraftDoesNotOfferItsResultsOnTheNewOne(): void
    {
        $this->service->request($this->menu);
        Menus::versions()->saveDraft($this->menu, Menus::content(Menus::tree(['later'])), 'editor');
        Objects::get(Worker::class)->process($this->menu, 1);
        self::assertSame(['stale', []], [$this->review()['state'], $this->review()['items']]);
    }

    #[DbIsolation(true), Config('hryvinskyi_mega_menu/suggestions/ai', 1)]
    #[Config('general/locale/code', 'pl_PL', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheNavigationCountIncludesOtherMenusAndDropsAnsweredAndStaleRows(): void
    {
        $before = $this->service->waitingEverywhere();
        $first = $this->menu;
        $this->generate();
        $this->menu = Menus::stored(
            'second-suggestions',
            'Second',
            [1],
            Menus::versions()->draftOf($first)->getTree()
        )->getId();
        $second = $this->generate();
        self::assertSame($before + 6, $this->service->waitingEverywhere());
        self::assertSame(3, $this->service->waiting($first, 1));
        self::assertSame(0, $this->service->waiting($first, 2));
        $counts = Objects::get(WaitingSuggestionsInterface::class)->byStoreView();
        self::assertSame([[1 => 3], [1 => 3]], [$counts[$first] ?? null, $counts[$this->menu] ?? null]);
        $this->service->reject(...[...$this->stamp($second), $second['items'][0]['id']]);
        Menus::versions()->saveDraft($first, Menus::content(Menus::tree(['later'])), 'editor');
        self::assertSame($before + 2, $this->service->waitingEverywhere());
    }

    #[DbIsolation(true), Config('hryvinskyi_mega_menu/suggestions/ai', 1)]
    #[Config('general/locale/code', 'pl_PL', ScopeInterface::SCOPE_STORE, 'default')]
    public function testARejectedModelChangeStaysAnsweredWhenTheWorkerReturnsItAgain(): void
    {
        $review = $this->generate();
        $this->service->reject(...[...$this->stamp($review), $review['items'][0]['id']]);
        $new = $this->generate();
        self::assertSame([1, 2], [$new['rejected'], $this->service->waiting($this->menu)]);
        self::assertNotContains($review['items'][0]['id'], array_column($new['items'], 'id'));
        $this->expectException(StaleDraftException::class);
        $this->service->accept(...[...$this->stamp($review), [$review['items'][1]['id']], 'late']);
    }

    #[DbIsolation(true), Config('hryvinskyi_mega_menu/suggestions/ai', 1)]
    #[Config('general/locale/code', 'pl_PL', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAWholeLanguageIsOneRevisionAndKeepsDesignAndPlacement(): void
    {
        $review = $this->generate();
        $translations = array_slice(array_column($review['items'], 'id'), 1, 2);
        $this->service->accept(...[...$this->stamp($review), $translations, 'admin']);
        $saved = Menus::versions()->draftOf($this->menu);
        self::assertSame([$review['revision'] + 1, 'Torby', 'Inne', '#7a4b1f', 'manual', [1], 2, null], [
            $saved->getRevision(), $saved->getTree()?->find('a')?->getValues()->texts('t')['default'] ?? null,
            $saved->getTree()?->find('b')?->getValues()->texts('t')['default'] ?? null,
            $saved->getDesign()?->getAccent(),
            $saved->getPlacement()?->getPlace(),
            $saved->getPlacement()?->getStoreIds(),
            $this->review()['accepted'], Menus::versions()->regularInEffect($this->menu),
        ]);
    }

    #[DbIsolation(true), Config('hryvinskyi_mega_menu/suggestions/ai', 1)]
    #[Config('general/locale/code', 'pl_PL', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAStaleTranslationInABatchLeavesEveryOtherTranslationUnanswered(): void
    {
        $review = $this->generate();
        try {
            $this->service->accept(...[...$this->stamp($review), [$review['items'][1]['id'], 'gone'], 'admin']);
            self::fail('A missing translation must invalidate the batch.');
        } catch (StaleDraftException) {
            self::assertSame([$review['revision'], 3], [Menus::versions()->draftOf($this->menu)->getRevision(),
                $this->service->waiting($this->menu)]);
        }
    }

    #[DbIsolation(false), Config('hryvinskyi_mega_menu/suggestions/ai', 1)]
    #[Config('general/locale/code', 'pl_PL', ScopeInterface::SCOPE_STORE, 'default')]
    public function testRollbackUndoesBothTheEditedTitleAndTheAnswer(): void
    {
        $review = $this->generate();
        $answer = [...$this->stamp($review), [$review['items'][1]['id']], 'admin', 'Edited'];
        $rollback = new \UnderflowException('Cancel both changes');
        $this->expectExceptionObject($rollback);
        try {
            Objects::get(TransactionInterface::class)->run(function () use ($answer, $rollback): void {
                $this->service->accept(...$answer);
                self::assertSame('Edited', Menus::versions()->draftOf($this->menu)
                    ->getTree()?->find('a')?->getValues()->texts('t')['default'] ?? null);
                self::assertSame(1, $this->review()['accepted']);
                throw $rollback;
            });
        } finally {
            self::assertSame([$review['revision'], 0, 3], [Menus::versions()->draftOf($this->menu)->getRevision(),
                $this->review()['accepted'], $this->service->waiting($this->menu)]);
        }
    }

    #[DbIsolation(true), Config('hryvinskyi_mega_menu/suggestions/ai', 1)]
    #[Config('general/locale/code', 'pl_PL', ScopeInterface::SCOPE_STORE, 'default')]
    public function testRegroupReplayCreatesJustOneUndatedCampaignWithThePreviewedChanges(): void
    {
        $review = $this->generate();
        $id = $review['items'][0]['id'];
        $preview = $this->service->preview(...[...$this->stamp($review), $id]);
        $answer = [...$this->stamp($review), [$id], 'admin'];
        $campaign = Menus::versions()->get($this->service->accept(...$answer));
        $applied = Objects::get(TreeChangesInterface::class)->apply($preview['before'], $campaign->getChanges());
        self::assertNotSame($preview['before']->getIds(), $applied->getIds());
        self::assertSame(Menus::parser()->print($preview['after']), Menus::parser()->print($applied));
        self::assertSame('Bags by use', $campaign->getName());
        try {
            $this->service->accept(...$answer);
            self::fail('The same campaign was accepted twice.');
        } catch (StaleDraftException) {
            self::assertSame([null, null, 2, $review['revision']], [$campaign->getStartsAt(), $campaign->getEndsAt(),
                count(Menus::versions()->listOf($this->menu)), Menus::versions()->draftOf($this->menu)->getRevision()]);
        }
    }

    #[DbIsolation(true), Config('hryvinskyi_mega_menu/suggestions/ai', 1)]
    #[Config('general/locale/code', 'pl_PL', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAnEditorSaveAfterReviewIsNeverOverwritten(): void
    {
        $review = $this->generate();
        Menus::versions()->saveDraft($this->menu, Menus::content(Menus::tree(['other'])), 'another');
        $this->expectException(StaleDraftException::class);
        $this->service->accept(...[...$this->stamp($review), [$review['items'][0]['id']], 'admin']);
    }

    #[DbIsolation(true), Config('hryvinskyi_mega_menu/suggestions/ai', 1)]
    #[Config('general/locale/code', 'pl_PL', ScopeInterface::SCOPE_STORE, 'default')]
    public function testANewRegularBaseInvalidatesRegroupEvenWithoutADraftEdit(): void
    {
        $review = $this->generate();
        Menus::versionStore()->insertRegular(
            $this->menu,
            1,
            Menus::parser()->print(Menus::tree(['other'])),
            Menus::design(),
            '2000-01-01 00:00:00',
            '2000-01-01 00:00:00',
            'admin',
            ''
        );
        $this->expectException(StaleDraftException::class);
        $this->service->accept(...[...$this->stamp($review), [$review['items'][0]['id']], 'admin']);
    }

    /** @return Review */
    private function generate(): array
    {
        $provider = $this->createStub(ProviderInterface::class);
        $provider->method('status')->willReturn([
            'available' => true, 'model' => 'local', 'budget' => '', 'spent' => '',
        ]);
        $provider->method('propose')->willReturn([
            ['action' => 'translation', 'target' => 'a', 'text' => 'Torby', 'groups' => []],
            ['action' => 'translation', 'target' => 'b', 'text' => 'Inne', 'groups' => []],
            ['action' => 'regroup', 'target' => 'block', 'text' => 'by use', 'groups' => [
                ['title' => 'Travel', 'categories' => [4]], ['title' => 'Work', 'categories' => [5]],
            ]],
        ]);
        $pool = $this->createStub(ProviderPoolInterface::class);
        $pool->method('available')->willReturn($provider);
        $signals = $this->createStub(SignalsInterface::class);
        $signals->method('read')->willReturn(['locale' => 'pl_PL'] + EvidenceFixture::of([
            EvidenceFixture::category(4, 2, 'Bags'), EvidenceFixture::category(5, 2, 'Belts'),
        ]));
        $this->service->refresh($this->menu, 1);
        $panels = $this->createStub(Panels::class);
        $panels->method('of')->willReturn(['block' => [4, 5]]);
        $generation = Objects::create(Generation::class, [
            'providers' => $pool, 'signals' => $signals, 'panels' => $panels,
        ]);
        Objects::create(Worker::class, ['generation' => $generation])->process($this->menu, 1);
        return $this->review();
    }

    /** @return Review */
    private function review(): array
    {
        return $this->service->review($this->menu, 1);
    }

    /**
     * @param Review $review
     * @return array{int,int,int,int,string}
     */
    private function stamp(array $review): array
    {
        return [$this->menu, 1, $review['generation'], $review['revision'], $review['baseKey']];
    }
}
