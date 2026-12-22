<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Transfer;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\BlockKindFake;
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
                    ['Women › Outlet › “Outlet coats”', 'Outlet'],
                    '/women/outlet.html',
                ],
                ['cms:lookbook-ss27', 'cms', 'lookbook-ss27', ['Lookbook'], '/lookbook-ss27'],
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

    /**
     * @return array<string, array{list<array<string,mixed>>, list<string>}>
     */
    public static function places(): array
    {
        $outlet = ['id' => 'i_outlet', 'k' => 'item', 't' => ['*' => 'Outlet'], 'link' => self::OUTLET];

        return [
            'of a file with several menus, each place starts with its menu' => [
                [F::menu([$outlet]), F::menu([$outlet], ['name' => 'Trade menu'])],
                ['Main menu › “Outlet”', 'Trade menu › “Outlet”'],
            ],
            'an item without a title of its own is placed by its menu' => [
                [F::menu([['id' => 'i_outlet', 'k' => 'item', 'link' => self::OUTLET]])],
                ['Main menu'],
            ],
        ];
    }

    /**
     * @param list<array<string,mixed>> $menus
     * @param list<string> $places
     */
    #[DataProvider('places')]
    public function testAPlaceNamesItsMenuOnlyWhenTheFileHoldsSeveralOrTheItemHasNoTitle(
        array $menus,
        array $places
    ): void {
        $missing = (new F())->import()->preview(F::file($menus))->getMissingLinks();

        self::assertSame(
            [$places],
            array_map(static fn (MissingLinkInterface $link): array => $link->getUsedIn(), $missing)
        );
    }

    /**
     * What leaving the link to the outlet out does, by where that link stands
     *
     * The block kinds are test doubles: `filter` cannot work without its category, `banner` keeps itself without its
     * link.
     *
     * @return array<string, array{list<array<string,mixed>>, array{bool, bool, list<array<string,mixed>>}}>
     */
    public static function leftOut(): array
    {
        $link = ['id' => 'l_outlet', 'k' => 'link', 'link' => self::OUTLET];
        $links = static fn (array $kid): array => ['id' => 'b_links', 'k' => 'links', 'kids' => [$kid]];
        $women = static fn (array $block, array $to = ['k' => 'none']): array => [
            'id' => 'i_women', 'k' => 'item', 't' => ['*' => 'Women'], 'link' => $to, 'sub' => 'mega',
            'kids' => [['id' => 'c_1', 'k' => 'col', 'w' => 12, 'kids' => [$block]]],
        ];
        $bags = ['id' => 'l_bags', 'k' => 'link', 'link' => ['k' => 'none']];

        return [
            'an item of the bar goes alone' => [
                [['id' => 'i_outlet', 'k' => 'item', 'link' => self::OUTLET]],
                [false, false, []],
            ],
            'an item of the bar takes its submenu with it' => [
                [$women($links($bags), self::OUTLET)],
                [true, false, []],
            ],
            'a link in a submenu goes alone, and the rest of its item arrives' => [
                [$women($links($link))],
                [false, false, [['title' => 'Women', 'links' => []]]],
            ],
            'a block that cannot work without it goes too' => [
                [$women(['id' => 'b_filter', 'k' => 'filter', 'cat' => self::OUTLET])],
                [false, true, [['title' => 'Women', 'links' => []]]],
            ],
            'a block that works without it stays' => [
                [$women(['id' => 'b_banner', 'k' => 'banner', 'link' => self::OUTLET])],
                [false, false, [['title' => 'Women', 'links' => []]]],
            ],
            'the rest of an item arrives only while the item keeps its own link' => [
                [$women($links($link), ['k' => 'cms', 'id' => 'lookbook-ss27', 'address' => '/lookbook-ss27'])],
                [false, false, [['title' => 'Women', 'links' => ['cms:lookbook-ss27']]]],
            ],
        ];
    }

    /**
     * @param list<array<string,mixed>> $kids
     * @param array{bool, bool, list<array<string,mixed>>} $effect
     */
    #[DataProvider('leftOut')]
    public function testAMissingLinkTellsWhatGoesWithItAndWhichItemsOfTheBarArriveWithoutIt(
        array $kids,
        array $effect
    ): void {
        $fixture = new F([
            new BlockKindFake('filter', ['cat'], [], null, [], ['cat' => ['cat', 'root']]),
            new BlockKindFake('banner', ['link'], [], null, ['link']),
        ]);
        $missing = $fixture->import()->preview(F::file([F::menu($kids)]))->getMissingLinks();
        $outlet = array_values(array_filter(
            $missing,
            static fn (MissingLinkInterface $link): bool => $link->getKind() === 'cat'
        ));

        self::assertCount(1, $outlet);
        self::assertSame(
            $effect,
            [$outlet[0]->takesSubmenu(), $outlet[0]->takesBlock(), $outlet[0]->getHolders()]
        );
    }

    /**
     * @return array<string, array{array<string,string>, MissingLinkChoice}>
     */
    public static function suggestions(): array
    {
        $page = ['k' => 'cms', 'id' => 'lookbook-ss27'];

        return [
            'a page: its address may be a page to come' => [
                $page + ['address' => '/lookbook-ss27'],
                MissingLinkChoice::KeepAddress,
            ],
            'a page with no address to keep' => [$page + ['address' => ''], MissingLinkChoice::LeaveOut],
            'a category' => [self::OUTLET, MissingLinkChoice::LeaveOut],
        ];
    }

    /**
     * @param array<string,string> $link
     */
    #[DataProvider('suggestions')]
    public function testAPageWithAnAddressIsSuggestedToBeKeptAndAnythingElseToBeLeftOut(
        array $link,
        MissingLinkChoice $suggested
    ): void {
        $missing = (new F())->import()->preview(F::file([F::menu([
            ['id' => 'i_look', 'k' => 'item', 'link' => $link],
        ])]))->getMissingLinks();

        self::assertCount(1, $missing);
        self::assertSame($suggested, $missing[0]->getSuggestedChoice());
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
