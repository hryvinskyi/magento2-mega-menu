<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Transfer;

use Hryvinskyi\MegaMenu\Model\Transfer\ReferenceWalk;
use Hryvinskyi\MegaMenu\Model\Tree\ValuesReader;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\BlockKindFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReferenceKindsFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TransferFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFactoryFake;
use PHPUnit\Framework\TestCase;

class CampaignTransferTest extends TestCase
{
    private const OUTLET = ['k' => 'cat', 'path' => 'outlet', 'address' => '/outlet.html'];
    private const BLOCK = ['k' => 'cms', 'ident' => 'specials'];

    public function testExportPreservesAddedCmsBlocksAndTranslatesOnlyThePageLink(): void
    {
        $kinds = ReferenceKindsFixture::kinds();
        $walk = new ReferenceWalk($kinds, $kinds, new ValuesReader(new TreeFactoryFake()));
        $direct = ['op' => 'add', 'id' => 'promo', 'in' => 'col', 'to' => 0, 'part' => self::BLOCK];
        $column = ['op' => 'add', 'id' => 'new', 'in' => 'panel', 'to' => 1, 'part' => [
            'k' => 'col', 'w' => 6, 'kids' => [
                ['id' => 'offer'] + self::BLOCK,
                ['id' => 'links', 'k' => 'links', 'kids' => [[
                    'id' => 'contact', 'k' => 'link', 'link' => ['k' => 'cms', 'id' => 'contact'],
                ]]],
            ],
        ]];

        $export = $walk->exportChanges([$direct, $column]);

        $column['part']['kids'][1]['kids'][0]['link']['address'] = '/contact';
        self::assertSame([$direct, $column], $export);
    }

    public function testLeavingOutTheAddedItemsOwnLinkDropsTheAdditionWithAllItsLinks(): void
    {
        $fixture = new F();
        $next = ['op' => 'set', 'id' => 'home', 'badge' => 'New'];
        $file = self::file([[
            'op' => 'add', 'id' => 'sale', 'in' => '', 'to' => 0, 'part' => [
                'k' => 'item', 'link' => self::OUTLET, 'sub' => 'drop',
                'kids' => [['id' => 'help', 'k' => 'item', 'link' => ['k' => 'cms', 'id' => 'contact']]],
            ],
        ], $next]);

        $arrived = $fixture->import()->import($file, [], 'admin');

        self::assertSame(0, $arrived[0]->getLinks());
        self::assertSame([$next], json_decode($fixture->versions->campaigns[0]['changes'], true));
    }

    public function testAnAddedColumnLosesOnlyTheMissingChildAndTheOptionalLink(): void
    {
        $fixture = new F([new BlockKindFake('banner', ['link'], [], null, ['link'])]);
        $column = ['op' => 'add', 'id' => 'col', 'in' => 'home', 'to' => 0, 'part' => [
            'k' => 'col', 'w' => 12, 'kids' => [
                ['id' => 'promo'] + self::BLOCK,
                ['id' => 'banner', 'k' => 'banner', 'link' => self::OUTLET],
                ['id' => 'links', 'k' => 'links', 't' => ['*' => 'Shop'], 'kids' => [
                    ['id' => 'sale', 'k' => 'link', 'link' => self::OUTLET],
                    ['id' => 'bags', 'k' => 'link', 'link' => ['k' => 'cat', 'path' => 'women/bags']],
                ]],
            ],
        ]];
        $file = self::file([$column]);
        $preview = $fixture->import()->preview($file);
        $arrived = $fixture->import()->import($file, [], 'admin');

        self::assertSame(3, $preview->getMenus()[0]->getLinks());
        self::assertSame(['Sale', 'Sale › “Shop”'], $preview->getMissingLinks()[0]->getUsedIn());
        self::assertSame(1, $arrived[0]->getLinks());
        $column['part']['kids'][1]['link'] = ['k' => 'none'];
        $column['part']['kids'][2]['kids'] = [['id' => 'bags', 'k' => 'link', 'link' => ['k' => 'cat', 'id' => 12]]];
        self::assertSame([$column], json_decode($fixture->versions->campaigns[0]['changes'], true));
    }

    /**
     * @param list<array<string,mixed>> $changes
     */
    private static function file(array $changes): string
    {
        return F::file([F::menu(
            [['id' => 'home', 'k' => 'item', 'link' => ['k' => 'none'], 'sub' => 'mega']],
            ['campaigns' => [['name' => 'Sale', 'changes' => $changes]]]
        )]);
    }
}
