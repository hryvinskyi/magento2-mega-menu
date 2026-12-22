<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Editing;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReferenceKindsFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\LinkedThingInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use PHPUnit\Framework\TestCase;

/**
 * What a menu's draft links to, as the screen that edits the draft names it in one store view: each thing once,
 * wherever the draft links to it, under the store view's name, with the address of its page and, for a category,
 * the number of products that page lists; a thing the store view has no name for is not among them
 *
 * The shop: Women (12 products listed, all in stock), Bags (92 listed, 90 in stock, and the shop hides what is out
 * of stock) and the page About us. The bar links to Women twice, to Bags from a category group, to About us, and to
 * a category the store view does not have.
 */
class LinkedThingsTest extends TestCase
{
    private const WOMEN = 10;
    private const BAGS = 11;
    private const GONE = 99;

    public function testEveryThingTheDraftLinksToIsNamedOnceWithItsAddressAndTheProductsItsPageLists(): void
    {
        $shop = (new F())
            ->category(self::WOMEN, F::ROOT, 'Women')->figures(self::WOMEN, 12, 12, true)
            ->category(self::BAGS, F::ROOT, 'Bags')->figures(self::BAGS, 92, 90, true)
            ->page('about-us', 'About us');
        $bar = [
            ['id' => 'i_women', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => self::WOMEN]],
            ['id' => 'i_again', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => self::WOMEN], 't' => ['*' => 'Her']],
            ['id' => 'g_bags', 'k' => 'cats', 'root' => ['k' => 'cat', 'id' => self::BAGS]],
            ['id' => 'i_about', 'k' => 'item', 'link' => ['k' => 'cms', 'id' => 'about-us']],
            ['id' => 'i_gone', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => self::GONE]],
        ];

        $things = $shop->linkedThings($bar)->inDraft(F::MENU, F::STORE);

        self::assertSame(
            [
                [['k' => 'cat', 'id' => self::WOMEN], 'Women', F::url(self::WOMEN), 12],
                [['k' => 'cat', 'id' => self::BAGS], 'Bags', F::url(self::BAGS), 90],
                [['k' => 'cms', 'id' => 'about-us'], 'About us', ReferenceKindsFixture::BASE . 'about-us', null],
            ],
            array_map(
                static fn (LinkedThingInterface $thing): array => [
                    $thing->getReference(),
                    $thing->getName(),
                    $thing->getAddress(),
                    $thing->getProductCount(),
                ],
                $things
            )
        );
    }

    public function testAThingSeveralVersionsOfAMenuLinkToIsNamedOnceForAllOfThem(): void
    {
        $shop = (new F())->category(self::WOMEN, F::ROOT, 'Women')->category(self::BAGS, F::ROOT, 'Bags');
        $women = ['id' => 'i_women', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => self::WOMEN]];
        $bags = ['id' => 'i_women', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => self::BAGS]];

        $versions = array_map(
            static fn (array $kids): TreeInterface => TreeFixture::parser()->parse(TreeFixture::menu($kids)),
            [[$women], [$bags], [$bags, ['id' => 'i_again'] + $women]]
        );

        $things = $shop->linkedThings([])->inTrees($versions, F::STORE);

        self::assertSame(
            ['Women', 'Bags'],
            array_map(static fn (LinkedThingInterface $thing): string => $thing->getName(), $things)
        );
    }
}
