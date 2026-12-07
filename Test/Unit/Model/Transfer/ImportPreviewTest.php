<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Transfer;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\TransferFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ImportedMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\MissingLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\MissingLinkChoice;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What the preview of an import says about a file: its menus in figures, every link to a thing this shop lacks, and
 * where and when the file was exported
 */
class ImportPreviewTest extends TestCase
{
    private const OUTLET = ['k' => 'cat', 'path' => 'women/outlet', 'address' => '/women/outlet.html'];
    private const HOME = ['id' => 'i_home', 'k' => 'item', 'link' => ['k' => 'none']];

    public function testThePreviewDescribesEachMenuOfTheFileInFigures(): void
    {
        $preview = (new F())->import()->preview(self::file());

        self::assertSame(
            [['Main menu', 'main-menu', ['Regular menu', 'Black Friday'], 4, 1, 5, 2]],
            array_map(
                static fn (ImportedMenuInterface $menu): array => [
                    $menu->getName(),
                    $menu->getCode(),
                    $menu->getVersionNames(),
                    $menu->getBarItems(),
                    $menu->getBarItemsWithSubmenu(),
                    $menu->getLinks(),
                    $menu->getLinksFound(),
                ],
                $preview->getMenus()
            )
        );
    }

    public function testAThingLinkedFromTwoPlacesIsOneMissingLinkNamingEachPlaceByItsTitlesOutermostFirst(): void
    {
        $preview = (new F())->import()->preview(self::file());

        self::assertSame(
            [
                [
                    'cat:women/outlet',
                    'cat',
                    'women/outlet',
                    ['Main menu › Women › Outlet › Outlet coats', 'Main menu › Outlet'],
                    '/women/outlet.html',
                ],
                ['cms:lookbook-ss27', 'cms', 'lookbook-ss27', ['Main menu › Lookbook'], '/lookbook-ss27'],
            ],
            array_map(
                static fn (MissingLinkInterface $link): array => [
                    $link->getKey(),
                    $link->getKind(),
                    $link->getLabel(),
                    $link->getUsedIn(),
                    $link->getAddress(),
                ],
                $preview->getMissingLinks()
            )
        );
    }

    public function testTheIdentifierOfAnImportedMenuIsWorkedOutFromTheFilesIdentifier(): void
    {
        $file = F::file([F::menu([['id' => 'i_home', 'k' => 'item', 'link' => ['k' => 'none']]], [
            'code' => '../Main Menu',
        ])]);

        self::assertSame(
            ['main-menu'],
            array_map(
                static fn (ImportedMenuInterface $menu): string => $menu->getCode(),
                (new F())->import()->preview($file)->getMenus()
            )
        );
    }

    /**
     * @return array<string, array{array<string, mixed>, array{string, string}}>
     */
    public static function origins(): array
    {
        $longest = str_repeat('a', 249) . '.com';

        return [
            'a host name and an instant in the export\'s format' => [
                ['shop' => 'staging.linden-co.example', 'exported_at' => '2026-11-16 09:30:00'],
                ['staging.linden-co.example', '2026-11-16 09:30:00'],
            ],
            'a host name as long as a host name can be' => [
                ['shop' => $longest, 'exported_at' => '2026-11-16 09:30:00'],
                [$longest, '2026-11-16 09:30:00'],
            ],
            'a name one character longer than a host name can be' => [
                ['shop' => 'a' . $longest, 'exported_at' => '2026-11-16 09:30:00'],
                ['', '2026-11-16 09:30:00'],
            ],
            'a name with characters a host name cannot have' => [
                ['shop' => '<b>staging</b>.example/menus', 'exported_at' => '2026-11-16 09:30:00'],
                ['', '2026-11-16 09:30:00'],
            ],
            'an instant in another format' => [
                ['shop' => 'staging.example.com', 'exported_at' => '16.11.2026 09:30'],
                ['staging.example.com', ''],
            ],
            'values that are not text' => [
                ['shop' => 12, 'exported_at' => 20261116],
                ['', ''],
            ],
            'neither' => [[], ['', '']],
        ];
    }

    /**
     * What the file says of where and when it was exported is passed on only when it says it plainly; anything else
     * is passed on as nothing, and the file still reads
     *
     * @param array<string, mixed> $header
     * @param array{string, string} $origin
     */
    #[DataProvider('origins')]
    public function testThePreviewTellsWhereAndWhenTheFileWasExportedOnlyWhenTheFileSaysItPlainly(
        array $header,
        array $origin
    ): void {
        $file = TreeFixture::json(
            ['mega_menu_export' => 1] + $header + ['menus' => [F::menu([self::HOME])]]
        );

        $preview = (new F())->import()->preview($file);

        self::assertSame($origin, [$preview->getShop(), $preview->getExportedAt()]);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function addresses(): array
    {
        return [
            'a path of this shop' => ['/lookbook-ss27', '/lookbook-ss27'],
            'an address of another host' => ['https://other.example/x', ''],
            'an address that leaves the host to the browser' => ['//other.example/x', ''],
            'a script' => ['javascript:alert(1)', ''],
        ];
    }

    #[DataProvider('addresses')]
    public function testAnAddressIsKeptInPlaceOfAMissingLinkOnlyWhenItIsAPathOfThisShop(
        string $address,
        string $kept
    ): void {
        $fixture = new F();
        $file = F::file([F::menu([
            ['id' => 'i_look', 'k' => 'item', 'link' => ['k' => 'cms', 'id' => 'lookbook-ss27', 'address' => $address]],
            ['id' => 'i_home', 'k' => 'item', 'link' => ['k' => 'none']],
        ])]);
        $import = $fixture->import();

        $offered = array_map(
            static fn (MissingLinkInterface $link): string => $link->getAddress(),
            $import->preview($file)->getMissingLinks()
        );
        $import->import($file, ['cms:lookbook-ss27' => MissingLinkChoice::KeepAddress], 'admin');

        self::assertSame(
            [
                [$kept],
                [array_values(array_filter([
                    $kept === '' ? null : ['id' => 'i_look', 'k' => 'item', 'link' => ['k' => 'url', 'u' => $kept]],
                    ['id' => 'i_home', 'k' => 'item', 'link' => ['k' => 'none']],
                ]))],
            ],
            [$offered, $fixture->drafts()]
        );
    }

    /**
     * A menu with a regular version and a campaign: the bar holds four items, one with a panel; five links to a
     * category or a page, two of them to things this shop has
     */
    private static function file(): string
    {
        return F::file([F::menu(
            [
                [
                    'id' => 'i_women', 'k' => 'item', 't' => ['*' => 'Women'],
                    'link' => ['k' => 'cat', 'path' => 'women/bags', 'address' => '/women/bags.html'],
                    'sub' => 'mega',
                    'kids' => [[
                        'id' => 'c_1', 'k' => 'col', 'w' => 12,
                        'kids' => [[
                            'id' => 'b_outlet', 'k' => 'links', 't' => ['*' => 'Outlet'],
                            'kids' => [
                                [
                                    'id' => 'l_coats', 'k' => 'link', 't' => ['*' => 'Outlet coats'],
                                    'link' => self::OUTLET,
                                ],
                                [
                                    'id' => 'l_contact', 'k' => 'link',
                                    'link' => ['k' => 'cms', 'id' => 'contact', 'address' => '/contact'],
                                ],
                            ],
                        ]],
                    ]],
                ],
                ['id' => 'i_outlet', 'k' => 'item', 't' => ['*' => 'Outlet'], 'link' => self::OUTLET],
                [
                    'id' => 'i_look', 'k' => 'item', 't' => ['*' => 'Lookbook'],
                    'link' => ['k' => 'cms', 'id' => 'lookbook-ss27', 'address' => '/lookbook-ss27'],
                ],
                ['id' => 'i_sale', 'k' => 'item', 'link' => ['k' => 'url', 'u' => '/sale']],
            ],
            ['campaigns' => [[
                'name' => 'Black Friday',
                'starts_at' => '2026-11-27 00:00:00',
                'ends_at' => '2026-11-30 23:59:59',
                'changes' => [['op' => 'set', 'id' => 'i_sale', 't' => ['*' => 'Black Friday']]],
            ]]]
        )]);
    }
}
