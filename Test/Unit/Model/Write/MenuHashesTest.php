<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Write;

use Hryvinskyi\MegaMenu\Model\Menu\MenuDesignReader;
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

    private static function headOfMenuNamed(string $name): WrittenHeadInterface
    {
        $factory = new MenuFactoryFake();
        $menu = $factory->menu(
            7,
            'main-menu',
            $name,
            MenuInterface::PLACE_HEADER,
            [F::STORE],
            (new MenuDesignReader($factory))->defaults(),
            '2026-12-01 10:00:00',
            'console'
        );
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([
            ['id' => 'i_a', 'k' => 'item', 't' => ['*' => 'Bags'], 'link' => ['k' => 'none'], 'sub' => 'drop',
                'kids' => [['id' => 'i_b', 'k' => 'item', 't' => ['*' => 'Totes'], 'link' => ['k' => 'none']]]],
        ]));

        return (new F())->builder()->build($menu, $tree, F::STORE)->getHead();
    }
}
