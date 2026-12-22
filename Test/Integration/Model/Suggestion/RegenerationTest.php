<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Suggestion\Generation;
use Hryvinskyi\MegaMenu\Model\Suggestion\Queue;
use Hryvinskyi\MegaMenu\Model\Suggestion\SignalsInterface;
use Hryvinskyi\MegaMenu\Model\Suggestion\Worker;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\EvidenceFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReviewTextFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenuApi\Api\Exception\StaleDraftException;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderPoolInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\SuggestionsInterface;
use Magento\Framework\Phrase;
use Magento\Framework\Phrase\Renderer\Placeholder;
use Magento\Framework\Phrase\RendererInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @phpstan-import-type Review from SuggestionsInterface
 * @phpstan-import-type Context from ProviderInterface
 * @phpstan-import-type Proposal from ProviderInterface
 */
#[DbIsolation(true)]
class RegenerationTest extends TestCase
{
    /** @var SuggestionsInterface */
    private SuggestionsInterface $service;
    /** @var int */
    private int $menu;

    protected function setUp(): void
    {
        $this->service = Objects::get(SuggestionsInterface::class);
        $kids = [];
        foreach (range(1, 13) as $index) {
            $kids[] = TreeFixture::item('label' . $index, ['t' => ['*' => 'Travel collection ' . $index]]);
        }
        $this->menu = Menus::stored(
            'regeneration',
            'Regeneration',
            [1],
            Menus::parser()->parse(TreeFixture::menu($kids))
        )->getId();
    }

    #[Config('hryvinskyi_mega_menu/suggestions/ai', 1)]
    #[Config('general/locale/code', 'pl_PL', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAnswersFreePlacesBeforeBothTheShopAndProviderLimits(): void
    {
        $review = $this->generate();
        self::assertCount(17, $review['items']);
        foreach ($review['items'] as $item) {
            $this->service->reject(
                $this->menu,
                1,
                $review['generation'],
                $review['revision'],
                $review['baseKey'],
                $item['id']
            );
        }
        $again = $this->generate();
        self::assertSame(['Category 6', 'Translation label13'], array_column($again['items'], 'proposed'));
    }

    #[Config('hryvinskyi_mega_menu/suggestions/ai', 1)]
    #[Config('general/locale/code', 'pl_PL', ScopeInterface::SCOPE_STORE, 'default')]
    public function testChangingTheStoreLanguageInvalidatesTheEntireTranslationBatch(): void
    {
        $this->assertStaleTranslations($this->generate('de_DE'));
    }

    #[Config('hryvinskyi_mega_menu/suggestions/ai', 1)]
    #[Config('general/locale/code', 'pl_PL', ScopeInterface::SCOPE_STORE, 'default')]
    public function testChangingTheViewCodeDoesNotRedirectReviewedTranslations(): void
    {
        $this->assertStaleTranslations($this->generate('pl_PL', 'former'));
    }

    /** @return array<string,array{string,string}> */
    public static function previousViews(): array
    {
        return [
            'locale changed' => ['en_GB', 'default'],
            'store code changed' => ['en_US', 'former'],
        ];
    }

    #[DataProvider('previousViews')]
    #[Config('hryvinskyi_mega_menu/suggestions/ai', 1)]
    #[Config('general/locale/code', 'en_US', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAShorterTitleCannotFollowAChangedStoreCodeOrLocale(string $locale, string $code): void
    {
        $review = $this->generate($locale, $code);
        $title = $review['items'][5];
        self::assertSame('title', $title['action']);
        try {
            $this->service->accept(
                $this->menu,
                1,
                $review['generation'],
                $review['revision'],
                $review['baseKey'],
                [$title['id']],
                'admin'
            );
            self::fail('A shorter title was written after the store code or locale changed.');
        } catch (StaleDraftException) {
            self::assertSame($review['revision'], Menus::versions()->draftOf($this->menu)->getRevision());
        }
    }

    public function testLegacyTranslationsWithoutALanguageCannotBeAccepted(): void
    {
        $this->service->request($this->menu);
        $queue = Objects::get(Queue::class);
        $claim = $queue->claim($this->menu, 1);
        self::assertNotNull($claim);
        $queue->finish($claim, ['askedAt' => null, 'failed' => false, 'signals' => $claim['job']['signals'],
            'pending' => [ReviewTextFixture::row(
                'translation',
                'translation',
                ['place' => 'bar', 'item' => '', 'language' => 'en_US'],
                ['draft' => 0, 'shown' => 1],
                current: 'Travel',
                proposed: 'Reisen'
            )]]);
        $job = $claim['job'];
        $this->expectException(StaleDraftException::class);
        $this->service->accept(
            $this->menu,
            1,
            $job['generation'],
            $job['revision'],
            $job['baseKey'],
            ['translation'],
            'admin'
        );
    }

    #[Config('hryvinskyi_mega_menu/suggestions/ai', 1)]
    #[Config('general/locale/code', 'pl_PL', ScopeInterface::SCOPE_STORE, 'default')]
    public function testReasonsAreRenderedForEachReaderEvenAfterSavingAnAnswer(): void
    {
        $review = $this->generate();
        $original = Phrase::getRenderer();
        $renderer = $this->createStub(RendererInterface::class);
        $renderer->method('render')->willReturnCallback(
            static fn (array $source, array $args): string => 'Reader ' . (new Placeholder())->render($source, $args)
        );
        try {
            Phrase::setRenderer($renderer);
            $items = $this->service->review($this->menu, 1)['items'];
            self::assertSame([
                'Reader 6 searches for “category 1” in the last 30 days, and nothing in the menu leads to Category 1.',
                'Reader Item of the bar. Reader It shows in angielski there today.',
            ], [$items[0]['reason'], $items[5]['reason']]);
            $this->service->reject(
                $this->menu,
                1,
                $review['generation'],
                $review['revision'],
                $review['baseKey'],
                $items[1]['id']
            );
        } finally {
            Phrase::setRenderer($original);
        }
        self::assertSame($review['items'][0], $this->service->review($this->menu, 1)['items'][0]);
    }

    /** @param Review $review */
    private function assertStaleTranslations(array $review): void
    {
        $ids = array_slice(array_column($review['items'], 'id'), 5, 2);
        self::assertCount(2, $ids);
        try {
            $this->service->accept(
                $this->menu,
                1,
                $review['generation'],
                $review['revision'],
                $review['baseKey'],
                $ids,
                'admin'
            );
            self::fail('The translation batch was written to a different language or view code.');
        } catch (StaleDraftException) {
            self::assertSame($review['revision'], Menus::versions()->draftOf($this->menu)->getRevision());
        }
    }

    /** @return Review */
    private function generate(string $locale = 'pl_PL', string $code = 'default'): array
    {
        $categories = [];
        foreach (range(1, 6) as $index) {
            $categories[] = EvidenceFixture::category(
                $index + 2,
                2,
                'Category ' . $index,
                7 - $index,
                'category ' . $index
            );
        }
        $signals = $this->createStub(SignalsInterface::class);
        $signals->method('read')
            ->willReturn(['locale' => $locale, 'code' => $code] + EvidenceFixture::of($categories));
        $provider = $this->createStub(ProviderInterface::class);
        $provider->method('propose')->willReturnCallback($this->proposeWording(...));
        $pool = $this->createStub(ProviderPoolInterface::class);
        $pool->method('available')->willReturn($provider);
        $this->service->request($this->menu);
        $generation = Objects::create(Generation::class, ['providers' => $pool, 'signals' => $signals]);
        Objects::create(Worker::class, ['generation' => $generation])->process($this->menu, 1);
        return $this->service->review($this->menu, 1);
    }

    /**
     * @param Context $input
     * @return list<Proposal>
     */
    private function proposeWording(array $input): array
    {
        $rows = [];
        foreach (array_slice($input['titles'], 0, 12) as $title) {
            $rows[] = ['action' => $title['translate'] ? 'translation' : 'title', 'target' => $title['key'],
                'text' => $title['translate'] ? 'Translation ' . $title['key'] : 'Travel', 'groups' => []];
        }
        return $rows;
    }
}
