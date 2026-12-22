<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Write;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use PHPUnit\Framework\TestCase;

/**
 * The bar's hash follows what a page prints of the bar alone; the submenus' hash follows every submenu
 */
class MenuHashesTest extends TestCase
{
    private static function head(string $barTitle, string $subcategory): WrittenHeadInterface
    {
        $shop = (new F())
            ->category(10, F::ROOT, 'Women')->stocked(10)
            ->category(20, 10, $subcategory)->stocked(20);

        return $shop->write([
            ['id' => 'i_w', 'k' => 'item', 't' => ['*' => $barTitle], 'link' => ['k' => 'cat', 'id' => 10],
                'sub' => 'drop', 'kids' => [['id' => 'g_w', 'k' => 'cats', 'root' => ['k' => 'cat', 'id' => 10]]]],
        ])->getHead();
    }

    public function testRenamingACategoryShownOnlyInASubmenuChangesTheSubmenusHashAndNotTheBarHash(): void
    {
        $before = self::head('Women', 'Dresses');
        $after = self::head('Women', 'Gowns');

        self::assertSame($before->getBarHash(), $after->getBarHash());
        self::assertNotSame($before->getSubmenusHash(), $after->getSubmenusHash());
        self::assertNotSame($before->getRevision(), $after->getRevision());
    }

    public function testANewTitleOfAnItemOfTheBarChangesTheBarHash(): void
    {
        $before = self::head('Women', 'Dresses');
        $after = self::head('Ladies', 'Dresses');

        self::assertNotSame($before->getBarHash(), $after->getBarHash());
        self::assertSame($before->getSubmenusHash(), $after->getSubmenusHash());
        self::assertNotSame($before->getRevision(), $after->getRevision());
    }

    public function testAnotherNameOfTheMenuChangesTheBarHashAndNotTheSubmenusHash(): void
    {
        $before = self::headOfMenuNamed('Main menu');
        $after = self::headOfMenuNamed('Top menu');

        self::assertNotSame($before->getBarHash(), $after->getBarHash());
        self::assertSame($before->getSubmenusHash(), $after->getSubmenusHash());
    }

    /**
     * @param array<string, mixed> $innerDesign the own design of the item inside the dropdown
     */
    private static function headOfMenuNamed(string $name, array $innerDesign = []): WrittenHeadInterface
    {
        $factory = new MenuFactoryFake();
        $menu = $factory->menu(
            7,
            'main-menu',
            $name,
            MenuInterface::PLACE_HEADER,
            [F::STORE],
            '2026-12-01 10:00:00',
            'console'
        );
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([
            ['id' => 'i_a', 'k' => 'item', 't' => ['*' => 'Bags'], 'link' => ['k' => 'none'], 'sub' => 'drop',
                'kids' => [['id' => 'i_b', 'k' => 'item', 't' => ['*' => 'Totes'], 'link' => ['k' => 'none']]
                    + ($innerDesign === [] ? [] : ['ds' => $innerDesign])]],
        ]));

        return (new F())->builder()->build($menu, $tree, F::design([]), F::STORE)->getHead();
    }

    /**
     * The head of a menu: an item whose dropdown holds a second item, and one whose panel shows a filter's swatches
     *
     * @param array<string, mixed> $innerDesign the own design of the item inside the dropdown
     * @param string $swatch the colour of the one value the filter block shows
     * @param string $accent the Design's accent
     */
    private static function styled(
        array $innerDesign,
        string $swatch = '#cc0000',
        string $accent = ''
    ): WrittenHeadInterface {
        $shop = (new F())->category(10, F::ROOT, 'Women')->stocked(10);
        $shop->attributeValues->value(10, 'color', 5, 'Red', 3, $swatch);
        $inner = ['id' => 'i_b', 'k' => 'item', 't' => ['*' => 'Totes'], 'link' => ['k' => 'none']];

        return $shop->writeWith([
            ['id' => 'i_a', 'k' => 'item', 't' => ['*' => 'Bags'], 'link' => ['k' => 'none'], 'sub' => 'drop',
                'kids' => [$inner + ($innerDesign === [] ? [] : ['ds' => $innerDesign])]],
            ['id' => 'i_w', 'k' => 'item', 't' => ['*' => 'Women'], 'link' => ['k' => 'none'], 'sub' => 'mega',
                'kids' => [['id' => 'c_1', 'k' => 'col', 'w' => 12, 'kids' => [[
                    'id' => 'b_1', 'k' => 'filter', 'attr' => 'color', 'show' => 'swatches',
                    'cat' => ['k' => 'cat', 'id' => 10],
                ]]]]],
        ], F::design($accent === '' ? [] : ['hl' => $accent]))->getHead();
    }

    public function testAColourChangedInsideASubmenuChangesTheStylesHashAndNotTheBarOrTheSubmenus(): void
    {
        $before = self::styled(['bg' => '#f3eee6']);
        $after = self::styled(['bg' => '#a13a1c']);

        self::assertNotSame($before->getStylesHash(), $after->getStylesHash());
        self::assertSame(
            [$before->getBarHash(), $before->getSubmenusHash()],
            [$after->getBarHash(), $after->getSubmenusHash()]
        );
    }

    public function testASwatchColourChangesTheStylesHashAndNotTheSubmenus(): void
    {
        $before = self::styled([], '#cc0000');
        $after = self::styled([], '#00cc00');

        self::assertNotSame($before->getStylesHash(), $after->getStylesHash());
        self::assertSame($before->getSubmenusHash(), $after->getSubmenusHash());
    }

    public function testAnotherAccentChangesTheStylesHashAndNotTheBar(): void
    {
        $before = self::styled([], '#cc0000', '#2f5d50');
        $after = self::styled([], '#cc0000', '#7a4b1f');

        self::assertNotSame($before->getStylesHash(), $after->getStylesHash());
        self::assertSame($before->getBarHash(), $after->getBarHash());
    }

    public function testAMenuWithNothingOfItsOwnToStyleHasNoStylesHashAndTheBarHashSaysWhetherItHasOne(): void
    {
        $head = self::headOfMenuNamed('Main menu');
        $styled = self::styled(['bg' => '#f3eee6']);
        $sameMenuStyled = self::headOfMenuNamed('Main menu', ['bg' => '#f3eee6']);

        self::assertSame('', $head->getStylesHash());
        self::assertSame(40, strlen($styled->getStylesHash()));
        self::assertNotSame($head->getBarHash(), $sameMenuStyled->getBarHash());
        self::assertSame($head->getSubmenusHash(), $sameMenuStyled->getSubmenusHash());
    }
}
