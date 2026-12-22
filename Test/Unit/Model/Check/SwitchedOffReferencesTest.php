<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Check;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFact;
use Hryvinskyi\MegaMenu\Model\Check\StoreContexts;
use Hryvinskyi\MegaMenu\Model\Check\StoreSpread;
use Hryvinskyi\MegaMenu\Model\Check\SwitchedOffReferences;
use Hryvinskyi\MegaMenu\Model\Transfer\ReferenceWalk;
use Hryvinskyi\MegaMenu\Model\Tree\ValuesReader;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CategoryReaderFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CheckFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReferenceKindsFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreViewMapFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteContextFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * A reference to a thing of the shop — a category, a CMS page — that the store view does not show is a warning, with
 * its kind and its place in the part, wherever in the part it stands; a reference that names no thing of the shop
 * is never one, even where it leads nowhere
 */
class SwitchedOffReferencesTest extends TestCase
{
    public function testAReferenceToAThingTheStoreViewsDoNotShowIsAWarningForAllOfThem(): void
    {
        $tree = [
            CheckFixture::part('a', 'item', ['link' => ['k' => 'cat', 'id' => 13]]),
            CheckFixture::part('b', 'item', ['link' => ['k' => 'cat', 'id' => 12]], [
                CheckFixture::part('c', 'col', [], [
                    CheckFixture::part('l', 'links', ['links' => [
                        ['link' => ['k' => 'url', 'u' => 'https://example.org/']],
                        ['link' => ['k' => 'cms', 'id' => 'imprint']],
                    ]]),
                    CheckFixture::part('t', 'banner', ['link' => ['k' => 'tab']]),
                ]),
            ]),
        ];

        self::assertSame(
            [
                ['switched_off', 'warn', 'a', null, ['kind' => 'cat', 'place' => 'link']],
                ['switched_off', 'warn', 'l', null, ['kind' => 'cms', 'place' => 'links[1].link']],
            ],
            CheckFixture::rows($this->check()->findings(CheckFixture::subject($tree, [1, 2])))
        );
    }

    public function testReferencesToThingsTheStoreViewsShowSayOk(): void
    {
        $tree = [
            CheckFixture::part('a', 'item', ['link' => ['k' => 'cat', 'id' => 12]]),
            CheckFixture::part('b', 'item', ['link' => ['k' => 'cms', 'id' => 'contact']]),
        ];

        self::assertSame(
            [['switched_off', 'ok', null, null, []]],
            CheckFixture::rows($this->check()->findings(CheckFixture::subject($tree, [1, 2])))
        );
    }

    /**
     * The check over the shop of the reference kinds' fixture, whose inactive category 13 keeps its path
     *
     * @return SwitchedOffReferences
     */
    private function check(): SwitchedOffReferences
    {
        $kinds = ReferenceKindsFixture::kinds(new CategoryReaderFake(
            [
                new CategoryFact(12, 3, 'Bags', ReferenceKindsFixture::BASE . 'women/bags.html', true, true, ''),
                new CategoryFact(13, 3, 'Last season', ReferenceKindsFixture::BASE . 'last.html', false, true, ''),
            ],
            [12 => 'women/bags', 13 => 'last-season'],
            [12 => '/women/bags.html', 13 => '/last.html']
        ));
        $reader = new ValuesReader(new TreeFactoryFake());

        return new SwitchedOffReferences(
            new CheckFixture(),
            new ReferenceWalk($kinds, $kinds, $reader),
            $reader,
            $kinds,
            $kinds,
            new StoreContexts(
                new StoreViewMapFake([1 => ['en', 'en_US'], 2 => ['de', 'de_DE']]),
                new WriteContextFactoryFake()
            ),
            new StoreSpread()
        );
    }
}
