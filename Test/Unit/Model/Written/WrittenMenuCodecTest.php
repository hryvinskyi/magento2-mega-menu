<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Written;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenDump;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use PHPUnit\Framework\TestCase;

class WrittenMenuCodecTest extends TestCase
{
    /**
     * A menu with a dropdown, a panel and tabs, every value of each filled in
     */
    private static function menu(): WrittenMenuInterface
    {
        $w = new WrittenFactoryFake();
        $picture = $w->picture('https://shop.test/media/a.jpg', 'https://shop.test/media/a@2x.jpg', 320, 200, 'A bag');
        $bags = $w->link('https://shop.test/de/bags.html', false, 'c12');
        $all = $w->entry('b_2:all', 'b_2', 'All bags', $bags);
        $block = $w->block(
            'b_2@21',
            'b_2',
            'products',
            'Picked for you',
            [$w->entry(
                'b_2:7',
                'b_2',
                'Tote',
                $w->link('https://shop.test/de/tote.html'),
                null,
                'Sale',
                true,
                3,
                $picture,
                '#ff0000',
                ['instance' => ['argument']]
            )],
            $all,
            $picture,
            $w->link('https://elsewhere.test/', true),
            ['ids' => [7, 8], 'names' => ['instance', 'argument'], 'columns' => 2, 'wide' => true, 'from' => 'new'],
            ['a' => ['xs']],
            ['cat_p_7', 'cat_p_8']
        );
        $column = $w->column('c_1', 'c_1', 4, ['instance' => ['argument' => 6]], ['b' => ['xl']], [$block]);
        $design = (new MenuFactoryFake())
            ->design('left', false, ['a' => 'l'], 'click', 'shift', 'accordion', 'page', 'needed');

        $entries = [
            $w->entry('i_home', 'i_home', 'Home', null, null, '', false, null, null, '', []),
            $w->entry('i_drop', 'i_drop', 'More', null, $w->dropdown([
                $w->entry('g_1:12', 'g_1', 'Bags', $bags, $w->dropdown([
                    $w->entry('g_1:13', 'g_1', 'Totes'),
                ]), '', false, 9),
            ])),
            $w->entry('i_bags', 'i_bags', 'Bags', $bags, $w->panel([$column], true), 'New', true, null, null, '', [
                'a' => ['xs', 's'],
            ]),
            $w->entry('i_women', 'i_women', 'Women', $w->link('/women'), $w->tabs([
                $w->tab('i_women@21', 'i_women', 'Dresses', $w->link('/dresses', false, 'c21'), 0, [$column]),
                $w->tab('i_women@22', 'i_women', 'Tops', null, null, []),
            ])),
        ];
        $head = $w->head(
            7,
            1,
            'main-menu',
            '1a2b3c4d5e6f',
            str_repeat('a', 40),
            str_repeat('b', 40),
            ['i_bags' => '{"type":"mega_menu/combine"}'],
            true,
            true,
            ['products'],
            ['cat_p_7', 'cat_p_8'],
            'page',
            'needed'
        );

        return $w->menu($head, 'Main menu', $design, $entries);
    }

    public function testAWrittenMenuComesBackFromItsStoredDocumentAsItWasWritten(): void
    {
        $codec = F::codec();
        $menu = self::menu();

        self::assertSame(WrittenDump::menu($menu), WrittenDump::menu($codec->decode($codec->encode($menu))));
    }
}
