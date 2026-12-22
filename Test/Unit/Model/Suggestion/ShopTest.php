<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Suggestion\Candidates;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\EvidenceFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ShopFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use PHPUnit\Framework\TestCase;

class ShopTest extends TestCase
{
    public function testMissingSearchedCategoriesAndQuietLeafsUseRealCountsWithoutDuplicatingAutomaticLinks(): void
    {
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([
            ['id' => 'blog', 'k' => 'item', 't' => ['*' => 'Journal'], 'link' => ['k' => 'url', 'u' => '/news']],
            TreeFixture::item('info', ['sub' => 'drop', 't' => ['*' => 'Info'], 'kids' => []]),
            ['id' => 'auto', 'k' => 'cats', 'root' => ['k' => 'cat', 'id' => 3]],
        ]));
        $categories = [
            EvidenceFixture::category(3, 2, 'Gear'),
            EvidenceFixture::category(4, 3, 'Bags', 50, 'bag'),
            EvidenceFixture::category(5, 3, 'Straps', 8, 'strap'),
            EvidenceFixture::category(6, 5, 'Clips', 8, 'clip'),
        ];
        $rows = ShopFixture::propose($tree, $categories, ['info' => 100, 'blog' => 1]);
        self::assertSame(['Clips', 'Gear', 'Info'], array_column(array_column($rows, 'item'), 'proposed'));
        self::assertSame(['searches', 'products', 'clicks'], array_column($rows, 'reasonKey'));
        self::assertSame([[8, 0], [3, 0], [1, 101]], array_map(
            static fn (array $row): array => [$row['value'], $row['total']],
            $rows
        ));
        $apply = new Candidates(TreeFixture::parser(), TreeFixture::changes());
        $changed = $apply->apply($tree, $rows, 'default', null);
        self::assertSame('info', $changed->parentOf('blog')?->getId());
        self::assertCount(5, $changed->getIds());
        self::assertCount(2, ShopFixture::propose($tree, $categories, []));
        self::assertCount(2, ShopFixture::propose($tree, $categories, ['blog' => 2, 'info' => 98]));
    }

    public function testAnItemThatCameToTheBarWhileClicksWereCountedIsNotCalledHardlyUsed(): void
    {
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([
            ['id' => 'blog', 'k' => 'item', 't' => ['*' => 'Journal'], 'link' => ['k' => 'url', 'u' => '/news']],
            ['id' => 'care', 'k' => 'item', 't' => ['*' => 'Care'], 'link' => ['k' => 'url', 'u' => '/care']],
            TreeFixture::item('info', ['sub' => 'drop', 't' => ['*' => 'Info'], 'kids' => []]),
        ]));
        $facts = EvidenceFixture::of(hits: ['info' => 200, 'blog' => 0, 'care' => 1], lasting: ['info', 'care']);

        $rows = ShopFixture::shop()->propose($tree, $facts, static fn (): bool => true);

        self::assertSame(['care'], array_column(array_column($rows, 'item'), 'target'));
    }

    public function testACategoryOfferedForAPanelIsNotOfferedForTheMenuAsWell(): void
    {
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([
            ['id' => 'bags', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 10], 'sub' => 'mega', 'kids' => [
                ['id' => 'one', 'k' => 'col', 'w' => 12, 'kids' => [['id' => 'list', 'k' => 'links', 'kids' => []]]],
            ]],
        ]));
        $rows = ShopFixture::propose($tree, [
            EvidenceFixture::category(10, 2, 'Bags'),
            EvidenceFixture::category(21, 2, 'Straps', 40, 'strap', [10 => 40]),
        ]);
        self::assertSame(['panel'], array_column($rows, 'reasonKey'));
    }

    public function testAnItemWithoutATitleOfItsOwnIsNamedAfterItsCategory(): void
    {
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([
            ['id' => 'care', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 7]],
            ['id' => 'page', 'k' => 'item', 'link' => ['k' => 'cms', 'id' => 'about']],
            TreeFixture::item('info', ['sub' => 'drop', 't' => ['*' => 'Info'], 'kids' => []]),
        ]));
        $rows = ShopFixture::propose(
            $tree,
            [EvidenceFixture::category(7, 2, 'Care')],
            ['care' => 1, 'page' => 0, 'info' => 99]
        );
        self::assertSame([['item' => 'Care', 'into' => 'Info']], array_column(array_column($rows, 'facts'), 'texts'));
    }

    public function testNoSilentPartialApplicationWhenAChangeCannotBePlaced(): void
    {
        $apply = new Candidates(TreeFixture::parser(), TreeFixture::changes());
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([TreeFixture::item('a')]));
        $this->expectException(\DomainException::class);
        $apply->checked($tree, '[{"op":"set","id":"a","t":{"*":"A"}},{"op":"remove","id":"missing"}]');
    }
}
