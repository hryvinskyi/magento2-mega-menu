<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Write;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\BlockKindFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenTabInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tabs over Women, whose subcategories are Dresses (5 listed, 3 in stock), Skirts (4 listed, none in stock) and
 * Tops (nothing of its own, something to buy below it)
 */
class TabsTest extends TestCase
{
    private const ITEM = [
        'id' => 'i_women', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 10], 'sub' => 'tabs',
        'src' => ['k' => 'cat', 'id' => 10],
        'kids' => [['id' => 'c_1', 'k' => 'col', 'w' => 12, 'kids' => [['id' => 'b_1', 'k' => 'tabcat']]]],
    ];

    private function shop(): F
    {
        return (new F())
            ->category(10, F::ROOT, 'Women')->figures(10, 5, 3, true)
            ->category(20, 10, 'Dresses')->figures(20, 5, 3, true)
            ->category(21, 10, 'Skirts')->figures(21, 4, 0, false)
            ->category(22, 10, 'Tops')->figures(22, 0, 0, true)
            ->block(new BlockKindFake(
                'tabcat',
                [],
                [],
                static fn (PartInterface $part, WriteContextInterface $context): WrittenBlockInterface
                    => (new WrittenFactoryFake())->block(
                        $part->getId(),
                        $part->getId(),
                        'tabcat',
                        'Category ' . $context->getTabCategoryId()
                    )
            ));
    }

    /**
     * @return array<string, array{bool, list<int>}>
     */
    public static function stockDisplay(): array
    {
        return [
            'the shop hides out-of-stock products' => [true, [3, 0]],
            'the shop shows out-of-stock products' => [false, [5, 0]],
        ];
    }

    /**
     * @param list<int> $counts
     */
    #[DataProvider('stockDisplay')]
    public function testThereIsOneTabForEachSubcategoryWithSomethingToBuyWithTheNumberItsPageLists(
        bool $hides,
        array $counts
    ): void {
        $shop = $this->shop();
        $shop->stock->hides = $hides;

        $submenu = $shop->write([self::ITEM])->getEntries()[0]->getSubmenu();

        self::assertSame('tabs', $submenu?->getKind());
        $tabs = $submenu->getTabs();
        self::assertSame(['Dresses', 'Tops'], array_map(static fn (WrittenTabInterface $tab): string
            => $tab->getTitle(), $tabs));
        self::assertSame($counts, array_map(static fn (WrittenTabInterface $tab): ?int => $tab->getCount(), $tabs));
        self::assertSame(F::url(20), $tabs[0]->getLink()?->getUrl());
    }

    public function testATabHoldsTheItemsColumnsWrittenWithItsCategoryUnderKeysThatEndInIt(): void
    {
        $tab = $this->shop()->write([self::ITEM])->getEntries()[0]->getSubmenu()?->getTabs()[1];

        self::assertNotNull($tab);
        self::assertSame('i_women@22', $tab->getKey());
        self::assertSame('i_women', $tab->getPartId());
        $column = $tab->getColumns()[0];
        self::assertSame('c_1@22', $column->getKey());
        self::assertSame('c_1', $column->getPartId());
        self::assertSame('Category 22', $column->getBlocks()[0]->getTitle());
    }
}
