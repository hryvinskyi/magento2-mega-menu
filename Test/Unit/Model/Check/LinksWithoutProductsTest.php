<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Check;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFact;
use Hryvinskyi\MegaMenu\Model\Check\LinksWithoutProducts;
use Hryvinskyi\MegaMenu\Model\Check\StoreContexts;
use Hryvinskyi\MegaMenu\Model\Check\StoreSpread;
use Hryvinskyi\MegaMenu\Model\Write\Rule\EmptyCategory;
use Hryvinskyi\MegaMenu\Model\Write\Rule\LinkToEmptyCategory;
use Hryvinskyi\MegaMenu\Model\Write\WriteSession;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CategoryAvailabilityFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CategoryReaderFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CheckFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MegaMenuConfigFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReferenceKindsFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreViewMapFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteContextFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use PHPUnit\Framework\TestCase;

/**
 * An item or a link the menu leaves out for a category with nothing to buy is a warning, and nothing else is: a
 * category that sells, one that is switched off, a banner that stays with its link, a shop that keeps such links
 */
class LinksWithoutProductsTest extends TestCase
{
    private const SELLS = 12;
    private const EMPTY = 13;
    private const SWITCHED_OFF = 14;

    public function testAnItemAndALinkOfABlockThatLeadToAnEmptyCategoryAreWarnings(): void
    {
        self::assertSame(
            [
                ['without_products', 'warn', 'empty', null, []],
                ['without_products', 'warn', 'link', null, []],
            ],
            CheckFixture::rows($this->check()->findings(CheckFixture::subject($this->tree(), [1, 2])))
        );
    }

    public function testAShopThatKeepsSuchLinksIsToldNothing(): void
    {
        self::assertSame(
            [['without_products', 'ok', null, null, []]],
            CheckFixture::rows($this->check(false)->findings(CheckFixture::subject($this->tree(), [1, 2])))
        );
    }

    /**
     * @return list<PartInterface>
     */
    private function tree(): array
    {
        return [
            CheckFixture::part('empty', 'item', ['link' => ['k' => 'cat', 'id' => self::EMPTY]]),
            CheckFixture::part('off', 'item', ['link' => ['k' => 'cat', 'id' => self::SWITCHED_OFF]]),
            CheckFixture::part('sells', 'item', ['link' => ['k' => 'cat', 'id' => self::SELLS]], [
                CheckFixture::part('col', 'col', [], [
                    CheckFixture::part('links', 'links', [], [
                        CheckFixture::part('link', 'link', ['link' => ['k' => 'cat', 'id' => self::EMPTY]]),
                        CheckFixture::part('page', 'link', ['link' => ['k' => 'cms', 'id' => 'contact']]),
                    ]),
                    CheckFixture::part('banner', 'banner', ['link' => ['k' => 'cat', 'id' => self::EMPTY]]),
                ]),
            ]),
        ];
    }

    /**
     * The check over a shop with a category that sells, an empty one and one that is switched off
     *
     * @param bool $leavesOut
     * @return LinksWithoutProducts
     */
    private function check(bool $leavesOut = true): LinksWithoutProducts
    {
        $base = ReferenceKindsFixture::BASE;
        $categories = new CategoryReaderFake([
            new CategoryFact(self::SELLS, 3, 'Bags', $base . 'bags.html', true, true, ''),
            new CategoryFact(self::EMPTY, 3, 'Training', $base . 'training.html', true, true, ''),
            new CategoryFact(self::SWITCHED_OFF, 3, 'Last season', $base . 'last.html', false, true, ''),
        ]);
        $figures = new CategoryAvailabilityFake();
        $figures->set(self::SELLS, 4, 4, true);
        $config = new MegaMenuConfigFake();
        $config->leavesOutEmpty = $leavesOut;
        $session = new WriteSession($categories, $figures);

        return new LinksWithoutProducts(
            new CheckFixture(),
            ReferenceKindsFixture::kinds($categories),
            new LinkToEmptyCategory($config, new EmptyCategory($session)),
            $session,
            new StoreContexts(
                new StoreViewMapFake([1 => ['en', 'en_US'], 2 => ['de', 'de_DE']]),
                new WriteContextFactoryFake()
            ),
            new StoreSpread()
        );
    }
}
