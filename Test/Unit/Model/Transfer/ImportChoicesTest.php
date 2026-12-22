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
use Hryvinskyi\MegaMenuApi\Api\MissingLinkChoice;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What an import stores in place of a link to a thing this shop does not have, in each place such a link stands, and
 * how many links each menu arrives with
 *
 * The block kinds are test doubles: `filter` cannot work without the category it reads, which is a category or the
 * root only; `banner` keeps itself without its link, which may be any link.
 */
class ImportChoicesTest extends TestCase
{
    private const KEY = 'cat:women/outlet';
    private const OUTLET = ['k' => 'cat', 'path' => 'women/outlet', 'address' => '/women/outlet.html'];
    private const ADDRESS = ['k' => 'url', 'u' => '/women/outlet.html'];
    private const BAGS = ['k' => 'cat', 'path' => 'women/bags', 'address' => '/women/bags.html'];
    private const HOME = ['id' => 'i_home', 'k' => 'item', 'link' => ['k' => 'none']];
    private const DESIGN = ['bg' => '#a13a1c', 'ic' => ['k' => 'img', 'v' => 'wysiwyg/sale.jpg', 'pos' => 'before']];

    /**
     * @return array<string, array{list<array<string,mixed>>, MissingLinkChoice|null, list<array<string,mixed>>}>
     */
    public static function places(): array
    {
        return [
            'an own design, a picture in it included, arrives as the file holds it' => [
                [self::HOME + ['ds' => self::DESIGN]],
                null,
                [self::HOME + ['ds' => self::DESIGN]],
            ],
            'an item whose link is left out goes with its submenu' => [
                [self::item('i_outlet', self::OUTLET, [self::column([self::links([])])]), self::HOME],
                MissingLinkChoice::LeaveOut,
                [self::HOME],
            ],
            'a missing link without a choice is left out' => [
                [self::item('i_outlet', self::OUTLET), self::HOME],
                null,
                [self::HOME],
            ],
            'a link of a links block left out goes alone' => [
                [self::item('i_women', ['k' => 'none'], [self::column([self::links([
                    ['id' => 'l_outlet', 'k' => 'link', 'link' => self::OUTLET],
                    ['id' => 'l_bags', 'k' => 'link', 'link' => self::BAGS],
                ])])])],
                MissingLinkChoice::LeaveOut,
                [self::item('i_women', ['k' => 'none'], [self::column([self::links([
                    ['id' => 'l_bags', 'k' => 'link', 'link' => ['k' => 'cat', 'id' => 12]],
                ])])])],
            ],
            'a block that cannot work without the reference goes with it' => [
                [self::item('i_women', ['k' => 'none'], [self::column([
                    ['id' => 'b_filter', 'k' => 'filter', 'cat' => self::OUTLET],
                    self::links([['id' => 'l_bags', 'k' => 'link', 'link' => self::BAGS]]),
                ])])],
                MissingLinkChoice::LeaveOut,
                [self::item('i_women', ['k' => 'none'], [self::column([
                    self::links([['id' => 'l_bags', 'k' => 'link', 'link' => ['k' => 'cat', 'id' => 12]]]),
                ])])],
            ],
            'a block that keeps itself without the reference loses only the link' => [
                [self::item('i_women', ['k' => 'none'], [self::column([
                    ['id' => 'b_banner', 'k' => 'banner', 'link' => self::OUTLET],
                ])])],
                MissingLinkChoice::LeaveOut,
                [self::item('i_women', ['k' => 'none'], [self::column([
                    ['id' => 'b_banner', 'k' => 'banner', 'link' => ['k' => 'none']],
                ])])],
            ],
            'a link kept as an address' => [
                [self::item('i_outlet', self::OUTLET), self::HOME],
                MissingLinkChoice::KeepAddress,
                [self::item('i_outlet', self::ADDRESS), self::HOME],
            ],
            'keeping a link that comes with no address leaves it out' => [
                [self::item('i_outlet', ['address' => ''] + self::OUTLET), self::HOME],
                MissingLinkChoice::KeepAddress,
                [self::HOME],
            ],
            'keeping a link where the field takes no address leaves it out' => [
                [self::item('i_women', ['k' => 'none'], [self::column([
                    ['id' => 'b_filter', 'k' => 'filter', 'cat' => self::OUTLET],
                    self::links([['id' => 'l_bags', 'k' => 'link', 'link' => self::BAGS]]),
                ])])],
                MissingLinkChoice::KeepAddress,
                [self::item('i_women', ['k' => 'none'], [self::column([
                    self::links([['id' => 'l_bags', 'k' => 'link', 'link' => ['k' => 'cat', 'id' => 12]]]),
                ])])],
            ],
        ];
    }

    /**
     * @param list<array<string,mixed>> $kids
     * @param list<array<string,mixed>> $stored
     */
    #[DataProvider('places')]
    public function testAMissingLinkIsLeftOutOrKeptAsAnAddressWhereItStands(
        array $kids,
        ?MissingLinkChoice $choice,
        array $stored
    ): void {
        $fixture = self::fixture();

        $fixture->import()->import(F::file([F::menu($kids)]), $choice === null ? [] : [self::KEY => $choice], 'admin');

        self::assertEquals([$stored], $fixture->drafts());
    }

    /**
     * @return array<string, array{list<array<string,mixed>>, MissingLinkChoice|null, int}>
     */
    public static function arrivals(): array
    {
        return [
            'with nothing missing, every link of the file arrives' => [
                [self::item('i_bags', self::BAGS), self::HOME],
                null,
                1,
            ],
            'a link left out does not arrive' => [
                [self::item('i_outlet', self::OUTLET), self::item('i_bags', self::BAGS)],
                MissingLinkChoice::LeaveOut,
                1,
            ],
            'a link kept as an address arrives' => [
                [self::item('i_outlet', self::OUTLET), self::item('i_bags', self::BAGS)],
                MissingLinkChoice::KeepAddress,
                2,
            ],
            'an item left out takes the links of its submenu with it' => [
                [
                    self::item('i_outlet', self::OUTLET, [self::column([self::links([
                        ['id' => 'l_bags', 'k' => 'link', 'link' => self::BAGS],
                        ['id' => 'l_totes', 'k' => 'link', 'link' => self::BAGS],
                    ])])]),
                    self::item('i_bags', self::BAGS),
                ],
                MissingLinkChoice::LeaveOut,
                1,
            ],
            'a block that stays without its link holds no link' => [
                [self::item('i_women', ['k' => 'none'], [self::column([
                    ['id' => 'b_banner', 'k' => 'banner', 'link' => self::OUTLET],
                    self::links([['id' => 'l_bags', 'k' => 'link', 'link' => self::BAGS]]),
                ])])],
                MissingLinkChoice::LeaveOut,
                1,
            ],
            'an address the parser refuses is left out, with the block that needs it' => [
                [self::item('i_women', ['k' => 'none'], [self::column([
                    ['id' => 'b_filter', 'k' => 'filter', 'cat' => self::OUTLET],
                    self::links([['id' => 'l_bags', 'k' => 'link', 'link' => self::BAGS]]),
                ])])],
                MissingLinkChoice::KeepAddress,
                1,
            ],
        ];
    }

    /**
     * @param list<array<string,mixed>> $kids
     */
    #[DataProvider('arrivals')]
    public function testAMenuArrivesWithTheLinksItsDraftHoldsCountedAsTheFileCountsThem(
        array $kids,
        ?MissingLinkChoice $choice,
        int $links
    ): void {
        $arrived = self::fixture()->import()->import(
            F::file([F::menu($kids)]),
            $choice === null ? [] : [self::KEY => $choice],
            'admin'
        );

        self::assertSame([$links], array_map(static fn ($menu): int => $menu->getLinks(), $arrived));
    }

    /**
     * @return array<string, array{MissingLinkChoice, list<array<string,mixed>>, int}>
     */
    public static function changes(): array
    {
        return [
            'left out: the change loses the link, and a change left with nothing to set goes' => [
                MissingLinkChoice::LeaveOut,
                [['op' => 'set', 'id' => 'i_home', 't' => ['*' => 'Outlet']]],
                0,
            ],
            'kept as an address: the change sets the address' => [
                MissingLinkChoice::KeepAddress,
                [
                    ['op' => 'set', 'id' => 'i_home', 't' => ['*' => 'Outlet'], 'link' => self::ADDRESS],
                    ['op' => 'set', 'id' => 'i_home', 'link' => self::ADDRESS],
                ],
                2,
            ],
        ];
    }

    /**
     * A campaign's links count among those a menu arrives with, as the file counts them
     *
     * @param list<array<string,mixed>> $stored
     */
    #[DataProvider('changes')]
    public function testAMissingLinkACampaignSetsIsLeftOutOfTheChangeOrKeptAsAnAddress(
        MissingLinkChoice $choice,
        array $stored,
        int $links
    ): void {
        $fixture = self::fixture();
        $file = F::file([F::menu([self::HOME], ['campaigns' => [[
            'name' => 'Outlet week',
            'starts_at' => '2026-12-01 00:00:00',
            'ends_at' => '2026-12-07 23:59:59',
            'changes' => [
                ['op' => 'set', 'id' => 'i_home', 't' => ['*' => 'Outlet'], 'link' => self::OUTLET],
                ['op' => 'set', 'id' => 'i_home', 'link' => self::OUTLET],
            ],
        ]]])]);

        $arrived = $fixture->import()->import($file, [self::KEY => $choice], 'admin');

        self::assertEquals(
            [[$stored], [$links]],
            [
                array_map(
                    static fn (array $campaign): mixed => json_decode($campaign['changes'], true),
                    $fixture->versions->campaigns
                ),
                array_map(static fn ($menu): int => $menu->getLinks(), $arrived),
            ]
        );
    }

    private static function fixture(): F
    {
        return new F([
            new BlockKindFake('filter', ['cat'], [], null, [], ['cat' => ['cat', 'root']]),
            new BlockKindFake('banner', ['link'], [], null, ['link'], ['link' => ['cat', 'cms', 'url', 'none']]),
        ]);
    }

    /**
     * @param array<string,mixed> $link
     * @param list<array<string,mixed>> $columns a panel of these columns; none for an item with no submenu
     * @return array<string, mixed>
     */
    private static function item(string $id, array $link, array $columns = []): array
    {
        return ['id' => $id, 'k' => 'item', 'link' => $link]
            + ($columns === [] ? [] : ['sub' => 'mega', 'kids' => $columns]);
    }

    /**
     * @param list<array<string,mixed>> $blocks
     * @return array<string, mixed>
     */
    private static function column(array $blocks): array
    {
        return ['id' => 'c_1', 'k' => 'col', 'w' => 12, 'kids' => $blocks];
    }

    /**
     * @param list<array<string,mixed>> $links
     * @return array<string, mixed>
     */
    private static function links(array $links): array
    {
        return ['id' => 'b_links', 'k' => 'links'] + ($links === [] ? [] : ['kids' => $links]);
    }
}
