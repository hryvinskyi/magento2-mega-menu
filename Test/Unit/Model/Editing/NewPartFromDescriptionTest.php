<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Editing;

use Hryvinskyi\MegaMenu\Model\Product\Source\ProductSources;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\DescriptionFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ProductSourceFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What a screen creates from the descriptions is a menu the engine reads back
 */
class NewPartFromDescriptionTest extends TestCase
{
    /**
     * What each shape of submenu starts with: each part's kind, its fields as they are read back, and what it holds
     *
     * @return array<string, array{string, list<array<string, mixed>>}>
     */
    public static function starts(): array
    {
        $ofItem = ['k' => 'cat', 'id' => DescriptionFixture::ITEM_CATEGORY];

        return [
            'nothing opens' => ['none', []],
            'a dropdown lists the subcategories of the item, without those with nothing to buy' => [
                'drop',
                [['k' => 'cats', 'root' => $ofItem, 'hideEmpty' => true, 'kids' => []]],
            ],
            'a panel lists them in a narrow column that ends with the category itself, beside room for more' => [
                'mega',
                [
                    ['k' => 'col', 'w' => 3, 'kids' => [[
                        'k' => 'cats',
                        't' => ['*' => 'Categories'],
                        'root' => $ofItem,
                        'hideEmpty' => true,
                        'viewAll' => true,
                        'kids' => [],
                    ]]],
                    ['k' => 'col', 'w' => 9, 'kids' => []],
                ],
            ],
            'tabs show four products of the open tab, without a heading' => [
                'tabs',
                [['k' => 'col', 'w' => 12, 'kids' => [[
                    'k' => 'products',
                    'src' => DescriptionFixture::SOURCE,
                    'cat' => ['k' => 'tab'],
                    'n' => 4,
                    'kids' => [],
                ]]]],
            ],
        ];
    }

    /**
     * @param list<array<string, mixed>> $expected
     */
    #[DataProvider('starts')]
    public function testAnItemGivenASubmenuHoldsWhatThatSubmenuStartsWithAndTheMenuIsReadBack(
        string $submenu,
        array $expected
    ): void {
        $shop = new DescriptionFixture();
        $fields = ['sub' => $submenu] + $shop->submenuFields($shop->partKind('item'), $submenu);
        $kids = $shop->startOf($submenu);

        $tree = $shop->parser->parse(TreeFixture::menu([
            $shop->stored('item', $kids === [] ? $fields : $fields + ['kids' => $kids]),
        ]));

        self::assertSame($expected, array_map(self::read(...), $tree->getParts()[0]->getChildren()));
    }

    public function testNewTabsShowTheSourceOfProductsNamedForThemRatherThanTheFirstTheShopHas(): void
    {
        $tabs = TreeFixture::submenuStructures(new ProductSources([
            new ProductSourceFake('picked'),
            new ProductSourceFake('new'),
        ]))->get('tabs')->describe();

        self::assertSame('new', $tabs?->getStartingParts()[0]->getParts()[0]->getValues()['src'] ?? null);
    }

    /**
     * A part as the engine read it: its kind, its fields and the parts inside it
     *
     * @return array<string, mixed>
     */
    private static function read(PartInterface $part): array
    {
        return ['k' => $part->getKind()] + $part->getValues()->toArray()
            + ['kids' => array_map(self::read(...), $part->getChildren())];
    }

    public function testANewColumnIsTheWholeWidthOfThePanel(): void
    {
        $shop = new DescriptionFixture();

        $tree = $shop->parser->parse(TreeFixture::menu([
            $shop->stored('item', ['sub' => 'mega', 'kids' => [$shop->stored('col')]]),
        ]));

        self::assertSame(12, $tree->getParts()[0]->getChildren()[0]->getValues()->number('w'));
    }

    public function testAnItemStartsAsATitleThatLeadsNowhereAndOpensNothing(): void
    {
        $shop = new DescriptionFixture();

        $tree = $shop->parser->parse(TreeFixture::menu([$shop->stored('item')]));

        $read = $tree->getParts()[0];
        self::assertSame('none', $read->getValues()->child('link')->text('k'), 'it links nowhere');
        self::assertSame([], $read->getChildren(), 'nothing opens under it');
    }
}
