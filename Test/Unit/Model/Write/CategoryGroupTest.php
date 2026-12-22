<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Write;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A category group among the items of the bar, over Women, Bags and Accessories below the root, in that order
 */
class CategoryGroupTest extends TestCase
{
    private function shop(): F
    {
        return (new F())
            ->category(10, F::ROOT, 'Women')->figures(10, 3, 3, true)
            ->category(11, F::ROOT, 'Bags')->figures(11, 9, 9, true)
            ->category(12, F::ROOT, 'Accessories')->figures(12, 5, 5, true);
    }

    /**
     * @param array<string,mixed> $fields
     * @return array<string, mixed>
     */
    private static function group(array $fields = []): array
    {
        return ['id' => 'g_top', 'k' => 'cats', 'root' => ['k' => 'root']] + $fields;
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function orders(): array
    {
        return [
            "the catalogue's order" => ['pos', ['Women', 'Bags', 'Zubehör']],
            'A to Z by the name shown' => ['name', ['Bags', 'Women', 'Zubehör']],
            'most products first' => ['count', ['Bags', 'Zubehör', 'Women']],
        ];
    }

    /**
     * @param list<string> $titles
     */
    #[DataProvider('orders')]
    public function testAGroupHoldsTheSubcategoriesOfItsCategoryInTheChosenOrder(string $sort, array $titles): void
    {
        $entries = $this->shop()->write([self::group([
            'sort' => $sort,
            'ov' => [['cat' => ['k' => 'cat', 'id' => 12], 't' => ['*' => 'Zubehör']]],
        ])])->getEntries();

        self::assertSame($titles, F::titles($entries));
    }

    public function testAnEntryOfAGroupIsKeyedByTheGroupAndItsCategoryAndLeadsToTheCategory(): void
    {
        $entry = $this->shop()->write([self::group()])->getEntries()[1];

        self::assertSame('g_top:11', $entry->getKey());
        self::assertSame('g_top', $entry->getPartId());
        self::assertSame(F::url(11), $entry->getLink()?->getUrl());
        self::assertSame('c11', $entry->getLink()->getTarget());
        self::assertNull($entry->getSubmenu());
    }

    public function testScreensHideEachGeneratedLinkButOnlyTheWrapperOfAColumnGroup(): void
    {
        $fields = ['root' => ['k' => 'cat', 'id' => 10], 'hide' => ['a' => ['phone' => true, 'm' => true]]];
        $entries = $this->shop()->category(20, 10, 'Dresses')->stocked(20)
            ->category(21, 10, 'Skirts')->stocked(21)
            ->write([
                ['id' => 'g_bar', 'k' => 'cats'] + $fields,
                [
                    'id' => 'i_women', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 10], 'sub' => 'mega',
                    'kids' => [[
                        'id' => 'c_1', 'k' => 'col', 'w' => 12,
                        'kids' => [['id' => 'b_group', 'k' => 'cats'] + $fields],
                    ]],
                ],
            ])->getEntries();

        $block = $entries[2]->getSubmenu()?->getColumns()[0]->getBlocks()[0];
        self::assertNotNull($block);
        $hidden = ['a' => ['phone', 'm']];
        self::assertSame(
            [$hidden, $hidden, $hidden, []],
            [
                $entries[0]->getHidden(),
                $entries[1]->getHidden(),
                $block->getHidden(),
                $block->getEntries()[0]->getHidden(),
            ]
        );
    }

    public function testAGroupHoldsNoMoreThanItsLimit(): void
    {
        $entries = $this->shop()->write([self::group(['max' => 2])])->getEntries();

        self::assertSame(['Women', 'Bags'], F::titles($entries));
    }

    public function testACategoryIsShownUnderTheNameAndBadgeTypedForItInThisMenu(): void
    {
        $entries = $this->shop()->write([self::group([
            'ov' => [[
                'cat' => ['k' => 'cat', 'id' => 11],
                't' => ['*' => 'Handbags', 'de' => 'Taschen'],
                'badge' => 'New',
            ]],
        ])])->getEntries();

        self::assertSame(['Women', 'Taschen', 'Accessories'], F::titles($entries));
        self::assertSame(['', 'New', ''], array_map(static fn ($entry): string => $entry->getBadge(), $entries));
    }

    public function testACategoryMarkedLeaveOutIsLeftOut(): void
    {
        $entries = $this->shop()->write([self::group([
            'ov' => [['cat' => ['k' => 'cat', 'id' => 11], 'hide' => true]],
        ])])->getEntries();

        self::assertSame(['Women', 'Accessories'], F::titles($entries));
    }

    public function testWithTwoLevelsEachCategoryBringsItsOwnSubcategoriesAsADropdown(): void
    {
        $shop = $this->shop()
            ->category(20, 10, 'Dresses')->stocked(20)
            ->category(21, 10, 'Skirts')->stocked(21);

        $entries = $shop->write([self::group(['depth' => 2])])->getEntries();

        $dropdown = $entries[0]->getSubmenu();
        self::assertSame('dropdown', $dropdown?->getKind());
        self::assertSame(['Dresses', 'Skirts'], F::titles($dropdown->getEntries()));
        self::assertSame('g_top:21', $dropdown->getEntries()[1]->getKey());
        self::assertNull($entries[1]->getSubmenu());
    }

    public function testAGroupOfCategoriesAddedLaterLeavesOutEveryCategoryWithAnItemOfItsOwnInTheBar(): void
    {
        $entries = $this->shop()->write([
            ['id' => 'i_bags', 'k' => 'item', 't' => ['*' => 'All bags'], 'link' => ['k' => 'cat', 'id' => 11]],
            self::group(['rest' => true]),
        ])->getEntries();

        self::assertSame(['All bags', 'Women', 'Accessories'], F::titles($entries));
    }

    /**
     * @return array<string, array{bool, list<string>}>
     */
    public static function includeInMenu(): array
    {
        return [
            'respected' => [true, ['Women', 'Accessories']],
            'not respected' => [false, ['Women', 'Bags', 'Accessories']],
        ];
    }

    /**
     * @param list<string> $titles
     */
    #[DataProvider('includeInMenu')]
    public function testACategoryLeftOutOfMenusIsInNoGroupWhileTheSettingRespectsIt(bool $respects, array $titles): void
    {
        $shop = (new F())
            ->category(10, F::ROOT, 'Women')->stocked(10)
            ->category(11, F::ROOT, 'Bags', true, false)->stocked(11)
            ->category(12, F::ROOT, 'Accessories')->stocked(12);
        $shop->config->respectsIncludeInMenu = $respects;

        self::assertSame($titles, F::titles($shop->write([self::group()])->getEntries()));
    }

    /**
     * @return array<string, array{bool, int, int, bool, list<string>}>
     */
    public static function stock(): array
    {
        return [
            'nothing to buy in it or below it' => [true, 2, 0, false, ['Women', 'Accessories']],
            'one product in stock' => [true, 2, 1, true, ['Women', 'Bags', 'Accessories']],
            'nothing of its own, something to buy below it' => [true, 0, 0, true, ['Women', 'Bags', 'Accessories']],
            'nothing to buy, with the switch off' => [false, 2, 0, false, ['Women', 'Bags', 'Accessories']],
        ];
    }

    /**
     * @param list<string> $titles
     */
    #[DataProvider('stock')]
    public function testAGroupThatLeavesOutCategoriesWithoutProductsLeavesOutThoseWithNothingToBuy(
        bool $hideEmpty,
        int $listed,
        int $inStock,
        bool $branchHasStock,
        array $titles
    ): void {
        $shop = $this->shop()->figures(11, $listed, $inStock, $branchHasStock);

        $entries = $shop->write([self::group(['hideEmpty' => $hideEmpty])])->getEntries();

        self::assertSame($titles, F::titles($entries));
    }
}
