<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Click;

use Hryvinskyi\MegaMenu\Model\Catalogue\ProductGlimpsesInterface;
use Hryvinskyi\MegaMenu\Model\Click\ClickLinks;
use Hryvinskyi\MegaMenu\Model\Write\Keys;
use Hryvinskyi\MegaMenu\Model\Write\WriteContext;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Product\ProductGlimpseInterface;
use PHPUnit\Framework\TestCase;

class ClickLinksTest extends TestCase
{
    public function testLazyPanelsKeepMemberCaseAndTabInEveryDestinationAndOmitControls(): void
    {
        $keys = new Keys();
        $f = new WrittenFactoryFake();
        $link = $f->link('/same');
        $tabs = [];
        foreach ([7, 8] as $id) {
            $in = (new WriteContext())->withData(1, 'en', 1, $id);
            $blocks = [
                $f->block(
                    $keys->of('cards', $in),
                    'cards',
                    'products',
                    'Picks',
                    all: $f->entry($keys->ofCategory('cards', $id, $in), 'cards', 'More', $link),
                    values: ['ids' => [7, 42, 99]]
                ),
                $f->block($keys->of('Ad', $in), 'Ad', 'banner', 'Sale', link: $link),
                $f->block($keys->of('colors', $in), 'colors', 'filter', 'Color', [
                    $f->entry($keys->ofOption('colors', 3, $in), 'colors', 'Red', $link),
                    $f->entry($keys->ofOption('colors', 4, $in), 'colors', 'Blue', $link),
                ]),
                $f->block($keys->of('links', $in), 'links', 'links', 'Brands', [
                    $f->entry($keys->of('A', $in), 'A', 'A', $link),
                    $f->entry($keys->of('a', $in), 'a', 'a', $link),
                    $f->entry($keys->of('plain', $in), 'plain', 'Text'),
                ]),
            ];
            $tabs[] = $f->tab($keys->of('Gear', $in), 'Gear', "Tab $id", $link, null, [
                $f->column($keys->of('col', $in), 'col', 12, [], [], $blocks),
            ]);
        }
        $head = $f->head(7, 1, 'shop', 'rev', '', '', [], false, true, [], [], 'open', 'lazy');
        $menu = $f->menu($head, 'Shop', WriteFixture::design(['trigger' => 'click']), [
            $f->entry('Gear', 'Gear', 'Gear', $link, $f->tabs($tabs)),
            $f->entry('home', 'home', 'Home', $link),
        ]);
        $product = $this->createStub(ProductGlimpseInterface::class);
        $product->method('getName')->willReturn('Hat');
        $products = $this->createStub(ProductGlimpsesInterface::class);
        $products->method('of')->willReturnMap([[1, [7, 42, 99], [7 => $product, 42 => $product]]]);
        $links = (new ClickLinks($products))->of($menu);
        self::assertEqualsCanonicalizing([
            'Gear@7', 'cards@7:p7', 'cards@7:p42', 'cards:7@7', 'Ad@7', 'colors:3@7', 'colors:4@7', 'A@7', 'a@7',
            'Gear@8', 'cards@8:p7', 'cards@8:p42', 'cards:8@8', 'Ad@8', 'colors:3@8', 'colors:4@8', 'A@8', 'a@8',
            'Gear', 'home',
        ], array_column($links, 'link'));
        self::assertContains([
            'top' => 'Gear', 'link' => 'cards@7:p42', 'title' => 'Hat',
            'barTitle' => 'Gear', 'where' => 'Tab 7 / Picks',
        ], $links);
    }

    public function testAutomaticMembersRemainUnderTheirOwnBarEvenWhenTheBarHasNoLink(): void
    {
        $f = new WrittenFactoryFake();
        $link = $f->link('/same');
        $menu = $f->menu(
            $f->head(7, 1, 'shop', 'rev', '', '', [], false, true, [], [], 'open', 'page'),
            'Shop',
            WriteFixture::design([]),
            [
                $f->entry('A', 'A', 'One', $link, $f->dropdown([
                    $f->entry('group:1', 'group', 'First', $link, $f->dropdown([
                        $f->entry('group:3', 'group', 'Third', $link, $f->dropdown([
                            $f->entry('group:4', 'group', 'Fourth', $link),
                        ])),
                    ])),
                    $f->entry('group:2', 'group', 'Second', $link),
                ])),
                $f->entry('B', 'B', 'Two', null, $f->panel([
                    $f->column('col', 'col', 12, [], [], [
                        $f->block('cats', 'cats', 'cats', 'Categories', [
                            $f->entry('cats:1', 'cats', 'First', $link),
                        ]),
                    ]),
                ])),
            ]
        );
        $links = (new ClickLinks($this->createStub(ProductGlimpsesInterface::class)))->of($menu);
        self::assertSame(
            ['A' => 'A', 'group:1' => 'A', 'group:3' => 'A', 'group:4' => 'A', 'group:2' => 'A', 'cats:1' => 'B'],
            array_column($links, 'top', 'link')
        );
        self::assertSame(['', '', 'First', 'First / Third', '', 'Categories'], array_column($links, 'where'));
    }
}
