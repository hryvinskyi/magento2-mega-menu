<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion;

use Hryvinskyi\MegaMenuApi\Api\Click\ClickReportInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuLookupInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFact;
use Hryvinskyi\MegaMenu\Model\Catalogue\DefaultStoreViewInterface;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Suggestion\Context;
use Hryvinskyi\MegaMenu\Model\Suggestion\LastingItems;
use Hryvinskyi\MegaMenu\Model\Suggestion\Panels;
use Hryvinskyi\MegaMenu\Model\Suggestion\Search\SearchEvidence;
use Hryvinskyi\MegaMenu\Model\Suggestion\Search\TermMatches;
use Hryvinskyi\MegaMenu\Model\Suggestion\Search\WordForms;
use Hryvinskyi\MegaMenu\Model\Suggestion\Signals;
use Hryvinskyi\MegaMenu\Model\Write\BarCategories;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\GroupReferences;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\LeftOutCategories;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\PrintedCategories;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\ShownSubcategories;
use Hryvinskyi\MegaMenu\Model\Write\Rule\EmptyCategory;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ListedNumber;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ShownTitle;
use Hryvinskyi\MegaMenu\Model\Write\WriteSession;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CategoryAvailabilityFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CategoryReaderFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\GroupEditingFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MegaMenuConfigFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReferenceKindsFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\SearchTermsFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ShopFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StockDisplayFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreClocksFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreViewsFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\VersionStoreFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteContextFactoryFake;
use PHPUnit\Framework\TestCase;

class CatalogueEvidenceTest extends TestCase
{
    /** @var CategoryReaderFake */
    private CategoryReaderFake $catalogue;
    /** @var CategoryAvailabilityFake */
    private CategoryAvailabilityFake $counts;
    /** @var SearchTermsFake */
    private SearchTermsFake $terms;
    /** @var MegaMenuConfigFake */
    private MegaMenuConfigFake $config;
    /** @var StockDisplayFake */
    private StockDisplayFake $stock;

    protected function setUp(): void
    {
        $this->catalogue = new CategoryReaderFake([
            new CategoryFact(3, 2, 'Empty', '', true, true, ''),
            new CategoryFact(4, 2, 'Bags', '', true, true, ''),
            new CategoryFact(5, 2, 'Hats', '', true, true, ''),
            new CategoryFact(6, 2, 'Outside', '', true, false, ''),
            new CategoryFact(7, 2, 'Bar', '', true, true, ''),
            new CategoryFact(8, 4, 'Travel', '', true, true, ''),
        ]);
        $this->counts = new CategoryAvailabilityFake();
        $this->counts->set(3, 2, 0, false);
        $this->counts->set(4, 1, 0, true);
        foreach ([5, 6, 7, 8] as $id) {
            $this->counts->set($id, 0, 0, true);
        }
        $this->config = new MegaMenuConfigFake();
        $this->stock = new StockDisplayFake(false);
        $this->terms = new SearchTermsFake();
    }

    public function testOnlyFrequentSearchesOfTheWindowCountForTheCategoriesTheMenuMayShow(): void
    {
        $counted = [
            ['2026-03-01', 'bag', 4, 3], ['2026-03-30', 'bag', 0, 2], ['2026-02-28', 'bag', 4, 50],
            ['2026-03-30', 'hat', 0, 4], ['2026-03-30', 'empty', 0, 9],
        ];
        foreach ($counted as [$day, $term, $origin, $times]) {
            $this->terms->start(1, $day, $term, $origin);
            for ($more = 1; $more < $times; $more++) {
                $this->terms->add(1, $day, $term, $origin);
            }
        }
        $facts = $this->signals($this->createStub(ClickReportInterface::class))->read(15, 1);
        self::assertSame(['terms' => 3, 'searches' => 18], $facts['read']);
        self::assertSame([
            ['term' => 'empty', 'searches' => 9, 'category' => 0],
            ['term' => 'bag', 'searches' => 5, 'category' => 4],
        ], $facts['terms']);
        $categories = array_column($facts['categories'], null, 'id');
        self::assertSame(['bag', 5, [0 => 2, 4 => 3]], [
            $categories[4]['term'], $categories[4]['searches'], $categories[4]['origins'],
        ]);
        self::assertSame(['', 0, []], [
            $categories[5]['term'], $categories[5]['searches'], $categories[5]['origins'],
        ]);
    }

    public function testListedCategoriesMustSurviveTheFixedLinkStockPolicy(): void
    {
        $signals = $this->signals($this->createStub(ClickReportInterface::class));
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([]));
        $proposed = static function () use ($signals, $tree): array {
            $rows = ShopFixture::shop()->propose($tree, $signals->read(15, 1), static fn (): bool => true);
            return array_column(array_column($rows, 'item'), 'proposed');
        };
        self::assertSame(['Bags'], $proposed());
        $this->config->leavesOutEmpty = false;
        self::assertSame(['Empty', 'Bags'], $proposed());
    }

    public function testACategoryIsSaidToListTheProductsItsPageShows(): void
    {
        $this->counts->set(5, 52, 13, true);
        $products = fn (): array => array_column(
            $this->signals($this->createStub(ClickReportInterface::class))->read(15, 1)['categories'],
            'products',
            'id'
        );
        self::assertSame(52, $products()[5], 'the shop shows what is out of stock');
        $this->stock->hides = true;
        self::assertSame(13, $products()[5], 'the shop keeps it off its category pages');
    }

    public function testTitleEvidenceCountsDestinationsIndependentlyOfBarMovement(): void
    {
        $clicks = $this->createStub(ClickReportInterface::class);
        $row = ['day' => '2026-03-30', 'storeId' => 1, 'top' => 'info', 'phone' => true];
        $clicks->method('daily')->willReturn([
            $row + ['link' => 'child', 'clicks' => 80],
            ['phone' => false] + $row + ['link' => 'child', 'clicks' => 15],
            $row + ['link' => 'info', 'clicks' => 5],
        ]);
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([
            TreeFixture::item('info', ['sub' => 'drop', 't' => ['*' => 'Info'], 'kids' => [
                TreeFixture::item('child', ['t' => ['*' => 'Contact']]),
            ]]),
        ]));
        $facts = $this->signals($clicks)->read(15, 1);
        $input = (new Context())->build($tree, $tree, $facts, false, true, true);
        self::assertSame(['info' => 5, 'child' => 95], array_column($input['titles'], 'clicks', 'key'));
        self::assertSame(['info' => 100], $facts['hits']);
    }

    public function testOnlyOneLevelPanelsThatKeepEveryRenderedMemberCanBecomeLinks(): void
    {
        $group = ['k' => 'cats', 'root' => ['k' => 'root'], 'rest' => true, 'hideEmpty' => true];
        $base = TreeFixture::parser()->parse(TreeFixture::menu([
            ['id' => 'own', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 7]],
            TreeFixture::item('bar', ['sub' => 'mega', 'kids' => [
                ['id' => 'column', 'k' => 'col', 'w' => 12, 'kids' => [
                    ['id' => 'shown'] + $group,
                    ['id' => 'nested', 'depth' => 2] + $group,
                    ['id' => 'extra', 'viewAll' => true] + $group,
                ]],
            ]]),
        ]));
        $references = ReferenceKindsFixture::kinds($this->catalogue);
        $session = new WriteSession($this->catalogue, $this->counts);
        $shown = new ShownSubcategories(
            $session,
            new GroupReferences($references),
            new LeftOutCategories($this->config, new EmptyCategory($session), $session),
            new PrintedCategories(TreeFixture::orders($session, new StockDisplayFake())),
            new ShownTitle(),
            new GroupEditingFactoryFake()
        );
        $panels = new Panels(
            new StoreViewsFake(),
            new WriteContextFactoryFake(),
            new BarCategories($references),
            $session,
            $shown
        );
        self::assertSame(['shown' => [4, 5]], $panels->of($base, 1));
    }

    private function signals(ClickReportInterface $clicks): Signals
    {
        $views = new StoreViewsFake();
        return new Signals(
            new StoreClocksFake(new \DateTimeImmutable('2026-03-30')),
            new Context(),
            $clicks,
            $this->terms,
            new SearchEvidence(new TermMatches(new WordForms(['en' => ['s' => '']]))),
            $this->catalogue,
            $this->counts,
            new ListedNumber(new WriteSession($this->catalogue, $this->counts), $this->stock),
            $this->catalogue,
            $views,
            $views,
            $views,
            $this->createStub(DefaultStoreViewInterface::class),
            $this->createStub(WrittenMenuLookupInterface::class),
            $this->config,
            new LastingItems(new VersionStoreFake(), new LiveVersionRule())
        );
    }
}
