<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Write;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\BlockKindFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use PHPUnit\Framework\TestCase;

/**
 * The bar of a menu on its own: the titles and links of the top level, and nothing of what opens under them
 *
 * What a reader of the bar alone never pays for: the blocks of a panel, which ask the shop for products, figures and
 * filter values.
 */
class BarWriterTest extends TestCase
{
    public function testTheBarIsTheTopLevelAndNothingThatOpensUnderAnItemIsAskedFor(): void
    {
        $asked = [];
        $products = new BlockKindFake(
            'products',
            ['n'],
            [],
            static function () use (&$asked): ?WrittenBlockInterface {
                $asked[] = 'the products block';

                return null;
            }
        );
        $fixture = (new F())->block($products);
        $tree = TreeFixture::parser([$products])->parse(TreeFixture::menu([[
            'id' => 'i_shop',
            'k' => 'item',
            't' => ['*' => 'Shop'],
            'link' => ['k' => 'none'],
            'sub' => 'mega',
            'kids' => [[
                'id' => 'c_1',
                'k' => 'col',
                'w' => 12,
                'kids' => [['id' => 'b_best', 'k' => 'products', 'n' => 3]],
            ]],
        ]]));

        $bar = $fixture->barWriter()->bar($tree, F::STORE);

        self::assertSame([['Shop'], null, []], [F::titles($bar), $bar[0]->getSubmenu(), $asked]);
    }

    public function testACategoryGroupAtTheTopLevelStillHoldsItsCategories(): void
    {
        $fixture = (new F())
            ->category(10, F::ROOT, 'Women')->stocked(10)
            ->category(11, 10, 'Dresses')->stocked(11)
            ->category(12, 10, 'Coats')->stocked(12);

        $bar = $fixture->barWriter()->bar(self::group(), F::STORE);

        self::assertSame(['Dresses', 'Coats'], F::titles($bar));
    }

    /**
     * A top level of one category group, over the subcategories of category 10
     */
    private static function group(): TreeInterface
    {
        return TreeFixture::parser()->parse(TreeFixture::menu([[
            'id' => 'g_top',
            'k' => 'cats',
            'root' => ['k' => 'cat', 'id' => 10],
        ]]));
    }
}
