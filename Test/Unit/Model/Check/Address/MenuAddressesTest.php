<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Check\Address;

use Hryvinskyi\MegaMenu\Model\Check\Address\MenuAddresses;
use Hryvinskyi\MegaMenu\Model\Check\Address\PathVerdict;
use Hryvinskyi\MegaMenu\Model\Check\Address\TypedAddresses;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Reference\UnfinishedAddress;
use Hryvinskyi\MegaMenu\Model\Transfer\ReferenceWalk;
use Hryvinskyi\MegaMenu\Model\Tree\ValuesReader;
use Hryvinskyi\MegaMenu\Model\Version\CurrentRegular;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuStoreFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReferenceKindsFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ShopPathsFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreViewMapFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\UtcClockFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\VersionStoreFake;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use PHPUnit\Framework\TestCase;

/**
 * The addresses the night checks are the absolute http and https addresses of every menu's draft, of the regular
 * version it shows now and of its campaigns, wherever in them a link stands, each once, and the paths of the shop only
 * a visit can judge, in each store view the menu serves or its draft places it in
 */
class MenuAddressesTest extends TestCase
{
    public function testTheNightChecksTheAddressesOfTheDraftTheLiveVersionAndTheCampaignsOnce(): void
    {
        $factory = new MenuFactoryFake();
        $versions = new VersionStoreFake([
            $this->version(1, 7, VersionInterface::KIND_REGULAR, 1, '2026-11-01 00:00:00', [
                $this->item('i_old', 'https://replaced.example/'),
            ]),
            $this->version(2, 7, VersionInterface::KIND_REGULAR, 2, '2026-12-01 00:00:00', [
                $this->item('i_live', 'https://live.example/'),
                $this->item('i_shared', 'https://shared.example/'),
            ]),
            $this->version(3, 7, VersionInterface::KIND_DRAFT, null, null, [
                $this->item('i_shared', 'https://shared.example/'),
                $this->item('i_path', '/sale'),
                $this->item('i_file', '/guide.pdf'),
                $this->item('i_mail', 'mailto:shop@example.com'),
                $this->item('i_new', 'https://'),
                ['id' => 'i_women', 'k' => 'item', 'link' => ['k' => 'none'], 'sub' => 'mega', 'kids' => [
                    ['id' => 'c_1', 'k' => 'col', 'w' => 12, 'kids' => [
                        ['id' => 'b_links', 'k' => 'links', 'kids' => [
                            ['id' => 'l_brand', 'k' => 'link',
                                'link' => ['k' => 'url', 'u' => 'http://brand.example/']],
                        ]],
                    ]],
                ]],
            ]),
            $factory->version(
                4,
                7,
                VersionInterface::KIND_CAMPAIGN,
                null,
                'Black Friday',
                null,
                '[{"op":"set","id":"i_live","link":{"k":"url","u":"https://campaign.example/"}}]',
                null,
                '2026-11-27 00:00:00',
                '2026-11-30 23:59:59',
                '2026-11-20 00:00:00',
                'admin',
                ''
            ),
            $this->version(5, 8, VersionInterface::KIND_DRAFT, null, null, [
                $this->item('i_other', 'https://other-menu.example/'),
                $this->item('i_path', '/sale'),
                $this->item('i_file', '/guide.pdf'),
            ], [3]),
        ]);
        $menus = new MenuStoreFake([$this->menu(7, []), $this->menu(8, [2])]);
        $kinds = ReferenceKindsFixture::kinds();
        $addresses = new MenuAddresses(
            $menus,
            $versions,
            new CurrentRegular($versions, new LiveVersionRule(), new UtcClockFake('2026-12-10 03:10:00')),
            $versions,
            new TypedAddresses(
                new ReferenceWalk($kinds, $kinds, new ValuesReader(new TreeFactoryFake())),
                new UnfinishedAddress()
            ),
            new ShopPathsFake([
                1 => ['/sale' => PathVerdict::Missing, '/guide.pdf' => PathVerdict::Undecided],
                2 => ['/sale' => PathVerdict::Undecided],
                3 => ['/guide.pdf' => PathVerdict::Undecided],
            ]),
            new StoreViewMapFake()
        );

        $found = $addresses->all();
        sort($found);

        self::assertSame(
            [
                'http://brand.example/',
                'https://campaign.example/',
                'https://live.example/',
                'https://other-menu.example/',
                'https://shared.example/',
                'https://shop.test/1/guide.pdf',
                'https://shop.test/2/sale',
                'https://shop.test/3/guide.pdf',
            ],
            $found
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function item(string $id, string $address): array
    {
        return ['id' => $id, 'k' => 'item', 'link' => ['k' => 'url', 'u' => $address]];
    }

    /**
     * @param list<array<string, mixed>> $kids
     * @param list<int>|null $storeIds where the draft places the menu; null for where the menu is
     */
    private function version(
        int $id,
        int $menuId,
        string $kind,
        ?int $number,
        ?string $liveFrom,
        array $kids,
        ?array $storeIds = null
    ): VersionInterface {
        return (new MenuFactoryFake([$this->menu(7, []), $this->menu(8, [2])], [1, 2, 3]))->version(
            $id,
            $menuId,
            $kind,
            $number,
            '',
            TreeFixture::menu($kids),
            null,
            $liveFrom,
            null,
            null,
            '2026-11-01 00:00:00',
            'admin',
            '',
            placement: $storeIds === null ? null : (string)json_encode(['place' => 'header', 'stores' => $storeIds])
        );
    }

    /**
     * @param list<int> $storeIds
     */
    private function menu(int $id, array $storeIds): MenuInterface
    {
        return (new MenuFactoryFake())->menu(
            $id,
            'menu-' . $id,
            'Menu ' . $id,
            MenuInterface::PLACE_HEADER,
            $storeIds,
            '2026-12-01 00:00:00',
            'admin'
        );
    }
}
