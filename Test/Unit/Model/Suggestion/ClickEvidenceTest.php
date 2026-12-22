<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion;

use Hryvinskyi\MegaMenuApi\Api\Click\ClickReportInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuLookupInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\DefaultStoreViewInterface;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Suggestion\Context;
use Hryvinskyi\MegaMenu\Model\Suggestion\LastingItems;
use Hryvinskyi\MegaMenu\Model\Suggestion\Search\SearchEvidence;
use Hryvinskyi\MegaMenu\Model\Suggestion\Search\TermMatches;
use Hryvinskyi\MegaMenu\Model\Suggestion\Search\WordForms;
use Hryvinskyi\MegaMenu\Model\Suggestion\Signals;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ListedNumber;
use Hryvinskyi\MegaMenu\Model\Write\WriteSession;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CategoryAvailabilityFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CategoryReaderFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MegaMenuConfigFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduleFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\SearchTermsFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ShopFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StockDisplayFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreClocksFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreViewsFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\VersionStoreFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ClickEvidenceTest extends TestCase
{
    /**
     * @return array<string, array{string, list<array{string, int, int}>}>
     */
    public static function starts(): array
    {
        return [
            'live since before the first day counted' => ['2026-03-01 07:59:59', [['journal', 0, 100]]],
            'live since the first day counted' => ['2026-03-01 08:00:01', []],
        ];
    }

    /**
     * @param string $live In UTC; the first day counted starts at 08:00 there, midnight in the store view's timezone
     * @param list<array{string, int, int}> $expected The item offered, its clicks and all clicks
     */
    #[DataProvider('starts')]
    public function testAZeroClickMoveRequiresAnEntryWrittenTheWholeTimeAndNestedClicksCountOnce(
        string $live,
        array $expected
    ): void {
        $document = TreeFixture::menu([
            ['id' => 'new', 'k' => 'item', 't' => ['*' => 'New'], 'link' => ['k' => 'url', 'u' => '/new']],
            ['id' => 'journal', 'k' => 'item', 't' => ['*' => 'Journal'], 'link' => ['k' => 'url', 'u' => '/blog']],
            TreeFixture::item('info', ['sub' => 'drop', 't' => ['*' => 'Info'], 'kids' => []]),
        ]);
        $leaf = $this->createStub(WrittenEntryInterface::class);
        $leaf->method('getKey')->willReturn('journal');
        $menu = $this->createStub(WrittenMenuInterface::class);
        $menu->method('getEntries')->willReturn([$leaf]);
        $lookup = $this->createStub(WrittenMenuLookupInterface::class);
        $lookup->method('writtenMenuOf')->willReturn($menu);
        $clicks = $this->createStub(ClickReportInterface::class);
        $row = ['day' => '2026-03-30', 'storeId' => 1, 'top' => 'info', 'phone' => true];
        $clicks->method('daily')->willReturn([
            $row + ['link' => 'child', 'clicks' => 80], $row + ['link' => 'other', 'clicks' => 20],
        ]);
        $views = new StoreViewsFake();
        $catalogue = new CategoryReaderFake();
        $counts = new CategoryAvailabilityFake();
        $signals = new Signals(
            new StoreClocksFake(new \DateTimeImmutable('2026-03-30', new \DateTimeZone('America/Los_Angeles'))),
            new Context(),
            $clicks,
            new SearchTermsFake(),
            new SearchEvidence(new TermMatches(new WordForms())),
            $catalogue,
            $counts,
            new ListedNumber(new WriteSession($catalogue, $counts), new StockDisplayFake()),
            $catalogue,
            $views,
            $views,
            $views,
            $this->createStub(DefaultStoreViewInterface::class),
            $lookup,
            new MegaMenuConfigFake(),
            new LastingItems(new VersionStoreFake([
                ScheduleFixture::regular(1, 1, $live, 15, tree: $document),
            ]), new LiveVersionRule())
        );
        $facts = $signals->read(15, 1);
        $rows = ShopFixture::shop()->propose(
            TreeFixture::parser()->parse($document),
            $facts,
            static fn (): bool => true
        );
        self::assertSame($expected, array_map(
            static fn (array $row): array => [$row['item']['target'], $row['value'], $row['total']],
            $rows
        ));
    }
}
