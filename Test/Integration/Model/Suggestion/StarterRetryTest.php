<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Menu\Seed\CatalogueSeed;
use Hryvinskyi\MegaMenu\Model\Suggestion\Generation;
use Hryvinskyi\MegaMenu\Model\Suggestion\Queue;
use Hryvinskyi\MegaMenu\Model\Suggestion\ReviewStore;
use Hryvinskyi\MegaMenu\Model\Suggestion\SignalsInterface;
use Hryvinskyi\MegaMenu\Model\Suggestion\Suggestions;
use Hryvinskyi\MegaMenu\Model\Suggestion\Worker;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\EvidenceFixture;
use Hryvinskyi\MegaMenuApi\Api\Data\NewMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderPoolInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\SuggestionsInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

#[DbIsolation(true)]
class StarterRetryTest extends TestCase
{
    #[Config('hryvinskyi_mega_menu/suggestions/ai', 1)]
    public function testAFailedSeedCanRetryUntilAcceptanceReplacesTheCatalogue(): void
    {
        $seed = Objects::get(CatalogueSeed::class)->seed($this->createStub(NewMenuInterface::class));
        $menu = Menus::stored('retry-seed', 'Catalogue', [1], $seed)->getId();
        $provider = $this->createStub(ProviderInterface::class);
        $provider->method('propose')->willReturn([[
            'action' => 'starter', 'target' => '', 'text' => 'Groups',
            'groups' => [['title' => 'Travel', 'categories' => [4]], ['title' => 'Town', 'categories' => [5]]],
        ]]);
        $pool = $this->createStub(ProviderPoolInterface::class);
        $pool->method('available')->willReturn($provider);
        $service = Objects::create(Suggestions::class, ['providers' => $pool]);
        $service->request($menu, true);
        $queue = Objects::get(Queue::class);
        $claim = $queue->claim($menu, 1);
        self::assertNotNull($claim);
        $queue->finish($claim, null);
        $failed = $service->review($menu, 1);
        self::assertSame(['failed', true], [$failed['state'], $failed['initial']]);
        $service->refresh($menu, 1, $failed['initial']);
        $this->generate($menu, $pool);
        $ready = $service->review($menu, 1);
        self::assertSame(['starter'], array_column($ready['items'], 'action'));
        $service->accept(
            $menu,
            1,
            $ready['generation'],
            $ready['revision'],
            $ready['baseKey'],
            [$ready['items'][0]['id']],
            'editor'
        );
        $saved = Objects::get(ReviewStore::class)->read($menu, 1);
        Menus::versions()->saveDraft($menu, Menus::content(Menus::tree(['edited'])), 'editor');
        $edited = $service->review($menu, 1);
        self::assertSame([false, 'stale', false], [$saved['initial'], $edited['state'], $edited['initial']]);
    }

    public function testAPreviousStarterFlagOnAChangedDraftOffersAnOrdinaryReview(): void
    {
        $menu = Menus::stored('replaced-seed', 'Changed', [1])->getId();
        $this->legacyStarter($menu);
        Menus::versions()->saveDraft($menu, Menus::content(Menus::tree(['custom'])), 'editor');
        $review = Objects::get(SuggestionsInterface::class)->review($menu, 1);
        self::assertSame(['stale', false], [$review['state'], $review['initial']]);
    }

    public function testARefreshFromAnOldTabAfterCustomizationCanRunWithoutAModel(): void
    {
        $tree = Menus::parser()->parse('{"v":1,"kids":[
            {"id":"catalogue","k":"cats","root":{"k":"root"},"t":{"*":"Hand picked"}}]}');
        $menu = Menus::stored('hand-picked', 'Custom', [1], $tree)->getId();
        $service = Objects::get(SuggestionsInterface::class);
        $service->refresh($menu, 1, true);
        $claim = Objects::get(Queue::class)->claim($menu, 1);
        self::assertNotNull($claim);
        self::assertFalse($claim['job']['initial']);
    }

    public function testAnOldQueuedStarterOnAReplacedSeedGeneratesShopSuggestions(): void
    {
        $menu = Menus::stored('old-starter', 'Old', [1], Menus::tree(['custom']))->getId();
        $this->legacyStarter($menu);
        $this->generate($menu, $this->createStub(ProviderPoolInterface::class));
        $review = Objects::get(SuggestionsInterface::class)->review($menu, 1);
        self::assertSame(['ready', ['add', 'add']], [$review['state'], array_column($review['items'], 'action')]);
    }

    private function legacyStarter(int $menu): void
    {
        Objects::get(SuggestionsInterface::class)->refresh($menu, 1);
        $reviews = Objects::get(ReviewStore::class);
        $job = $reviews->read($menu, 1);
        $job['initial'] = true;
        $reviews->save($job, Menus::versions()->draftOf($menu)->getId());
    }

    private function generate(int $menu, ProviderPoolInterface $pool): void
    {
        $signals = $this->createStub(SignalsInterface::class);
        $signals->method('read')->willReturn(EvidenceFixture::of([
            EvidenceFixture::category(4, 2, 'Bags'), EvidenceFixture::category(5, 2, 'Hats'),
        ]));
        $generation = Objects::create(Generation::class, ['providers' => $pool, 'signals' => $signals]);
        Objects::create(Worker::class, ['generation' => $generation])->process($menu, 1);
    }
}
