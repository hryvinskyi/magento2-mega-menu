<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Block;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\ProductSourceFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A products block over a source, `picked`, that chooses five products of Women and two of Dresses (5 listed, 3 in
 * stock) and none of Skirts; Archive is switched off
 */
class ProductsBlockTest extends TestCase
{
    private function shop(): F
    {
        return (new F())
            ->category(10, F::ROOT, 'Women')->stocked(10)
            ->category(20, 10, 'Dresses')->figures(20, 5, 3, true)
            ->category(21, 10, 'Skirts')->stocked(21)
            ->category(12, F::ROOT, 'Archive', false)->stocked(12)
            ->source(new ProductSourceFake('picked', [10 => [30, 10, 20, 40, 50], 20 => [7, 8], 12 => [1]]));
    }

    /**
     * The block a panel's only column holds, or null when the block was left out
     *
     * @param array<string,mixed> $fields
     */
    private static function written(F $shop, array $fields): ?WrittenBlockInterface
    {
        $item = [
            'id' => 'i_women', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 10], 'sub' => 'mega',
            'kids' => [[
                'id' => 'c_1', 'k' => 'col', 'w' => 12,
                'kids' => [
                    ['id' => 'b_1', 'k' => 'products'] + $fields
                        + ['src' => 'picked', 'cat' => ['k' => 'cat', 'id' => 10], 'n' => 4],
                ],
            ]],
        ];
        $panel = $shop->write([$item])->getEntries()[0]->getSubmenu();

        return $panel?->getColumns()[0]->getBlocks()[0];
    }

    public function testItNamesUpToItsNumberOfTheSourcesProductsBestFirstWithTheTagsThePlatformCleansForThem(): void
    {
        $block = self::written($this->shop(), []);

        self::assertNotNull($block);
        self::assertSame('products', $block->getKind());
        self::assertSame(['source' => 'picked', 'ids' => [30, 10, 20, 40]], $block->getValues());
        self::assertSame(['cat_p_30', 'cat_p_10', 'cat_p_20', 'cat_p_40', 'cat_p'], $block->getCacheTags());
        self::assertNull($block->getAll());
    }

    public function testInATabItLinksToTheTabsCategoryWithTheNumberItsPageLists(): void
    {
        $item = [
            'id' => 'i_women', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 10], 'sub' => 'tabs',
            'src' => ['k' => 'cat', 'id' => 10],
            'kids' => [[
                'id' => 'c_1', 'k' => 'col', 'w' => 12,
                'kids' => [['id' => 'b_1', 'k' => 'products', 'src' => 'picked', 'cat' => ['k' => 'tab'], 'n' => 1]],
            ]],
        ];

        $tab = $this->shop()->write([$item])->getEntries()[0]->getSubmenu()?->getTabs()[0];

        self::assertNotNull($tab);
        $block = $tab->getColumns()[0]->getBlocks()[0];
        self::assertSame([7], $block->getValues()['ids']);
        $all = $block->getAll();
        self::assertNotNull($all);
        self::assertSame(['Dresses', F::url(20), 3], [$all->getTitle(), $all->getLink()?->getUrl(), $all->getCount()]);
    }

    public function testTheBlockIsLeftOutWhenItsCategoryIsNotAvailable(): void
    {
        self::assertNull(self::written($this->shop(), ['cat' => ['k' => 'cat', 'id' => 12]]));
    }

    public function testWithNoProductToNameItKeepsItsHeadingAndTheTagThatRebuildsItWhenProductsChange(): void
    {
        $block = self::written($this->shop(), ['t' => ['*' => 'New in skirts'], 'cat' => ['k' => 'cat', 'id' => 21]]);

        self::assertNotNull($block);
        self::assertSame('New in skirts', $block->getTitle());
        self::assertSame(['source' => 'picked', 'ids' => []], $block->getValues());
        self::assertSame(['cat_p'], $block->getCacheTags());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refused(): array
    {
        return [
            'no product' => [['n' => 0], 'n'],
            'more than four' => [['n' => 5], 'n'],
            'a source nobody registered' => [['src' => 'newest'], 'src'],
        ];
    }

    /**
     * @param array<string, mixed> $fields
     */
    #[DataProvider('refused')]
    public function testANumberOutsideOneToFourOrAnUnknownSourceIsRefused(array $fields, string $field): void
    {
        try {
            self::written($this->shop(), $fields);
            self::fail('The block was accepted.');
        } catch (InvalidTreeException $e) {
            self::assertSame('kids[0].kids[0].kids[0].' . $field, $e->getPath());
        }
    }
}
