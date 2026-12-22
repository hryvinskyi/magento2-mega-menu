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
use Hryvinskyi\MegaMenuApi\Api\MissingLinkChoice;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ImportedCampaignTest extends TestCase
{
    private const OUTLET = ['k' => 'cat', 'path' => 'outlet', 'address' => '/outlet.html'];
    private const ITEM = ['k' => 'item', 'link' => ['k' => 'none']];
    private const MISSING = ['k' => 'item', 'link' => self::OUTLET];

    public function testThePreviewDoesNotOfferAnAddressOnlyAnAddedFilterWouldUse(): void
    {
        $fixture = self::withFilter();
        $file = self::offers([['id' => 'filter', 'k' => 'filter', 'cat' => self::OUTLET]]);

        $missing = $fixture->import()->preview($file)->getMissingLinks();

        self::assertSame('', $missing[0]->getAddress());
    }

    public function testAnAddedColumnKeepsTheAddressWhereItFitsAndCountsOnlySurvivingLinks(): void
    {
        $fixture = self::withFilter();
        $file = self::offers([
            ['id' => 'filter', 'k' => 'filter', 'cat' => self::OUTLET],
            ['id' => 'links', 'k' => 'links', 'kids' => [['id' => 'sale', 'k' => 'link', 'link' => self::OUTLET]]],
        ]);

        $arrived = $fixture->import()->import($file, ['cat:outlet' => MissingLinkChoice::KeepAddress], 'admin');

        self::assertSame(1, $arrived[0]->getLinks());
        $changes = TreeFixture::parser()->parseChanges($fixture->versions->campaigns[0]['changes']);
        $tree = TreeFixture::changes()->apply($fixture->menus->inserted[0]['draft'], $changes);
        self::assertSame(['home', 'offers', 'links', 'sale'], $tree->getIds());
        self::assertSame('/outlet.html', $tree->find('sale')?->getValues()->child('link')->text('u'));
    }

    public function testAChangeOfARegularPartKeepsTheAddressOnlyInTheFieldThatAcceptsOne(): void
    {
        $fixture = self::withFilter();
        $file = F::file([F::menu(
            [
                ['id' => 'home'] + self::ITEM,
                ['id' => 'shop', 'sub' => 'mega', 'kids' => [['id' => 'column', 'k' => 'col', 'w' => 12, 'kids' => [
                    ['id' => 'filter', 'k' => 'filter', 'cat' => ['k' => 'root'], 'attr' => 'color'],
                ]]]] + self::ITEM,
            ],
            ['campaigns' => [['name' => 'Sale', 'changes' => [
                ['op' => 'set', 'id' => 'filter', 'cat' => self::OUTLET, 'attr' => 'size'],
                ['op' => 'set', 'id' => 'home', 'link' => self::OUTLET, 't' => ['*' => 'Outlet']],
            ]]]]
        )]);

        $arrived = $fixture->import()->import($file, ['cat:outlet' => MissingLinkChoice::KeepAddress], 'admin');

        self::assertEquals(
            [
                [
                    ['op' => 'set', 'id' => 'filter', 'attr' => 'size'],
                    ['op' => 'set', 'id' => 'home', 'link' => ['k' => 'url', 'u' => '/outlet.html'],
                        't' => ['*' => 'Outlet']],
                ],
                1,
            ],
            [json_decode($fixture->versions->campaigns[0]['changes'], true), $arrived[0]->getLinks()]
        );
    }

    /**
     * @return array<string, array{bool, string|null, string|null}>
     */
    public static function dates(): array
    {
        return [
            'as the file gives them' => [true, '2026-11-27 00:00:00', '2026-11-30 23:59:59'],
            'left out for a person who may not publish' => [false, null, null],
        ];
    }

    #[DataProvider('dates')]
    public function testACampaignArrivesWithTheDatesOfTheFileOnlyWhenTheImportMayGiveThem(
        bool $withDates,
        ?string $startsAt,
        ?string $endsAt
    ): void {
        $fixture = new F();
        $file = F::file([F::menu([['id' => 'home'] + self::ITEM], ['campaigns' => [[
            'name' => 'Sale', 'starts_at' => '2026-11-27 00:00:00', 'ends_at' => '2026-11-30 23:59:59', 'changes' => [],
        ]]])]);

        $fixture->import()->import($file, [], 'admin', $withDates);

        $campaign = $fixture->versions->campaigns[0];
        self::assertSame([$startsAt, $endsAt], [$campaign['startsAt'], $campaign['endsAt']]);
    }

    /**
     * @return array<string,array{list<array<string,mixed>>,list<array<string,mixed>>,list<string>}>
     */
    public static function positions(): array
    {
        $a = TreeFixture::item('a');
        $b = TreeFixture::item('b');
        $drop = TreeFixture::item('drop', ['sub' => 'drop', 'kids' => [$a, $b]]);
        $missing = self::add('x', 0, '', self::MISSING);

        return [
            'a later addition precedes the original first item' => [
                [$a], [$missing, self::add('y', 1)], ['y', 'a'],
            ],
            'the original menu also loses missing items before the insertion point' => [
                [['id' => 'x'] + self::MISSING, $a], [self::add('y', 1)], ['y', 'a'],
            ],
            'only omissions before the target count, even after an insertion at the same slot' => [
                [$a, $b],
                [$missing, self::add('front', 0), self::add('z', 3, '', self::MISSING), self::add('y', 3)],
                ['front', 'a', 'y', 'b'],
            ],
            'a move without a holder uses its siblings after taking the moving item out' => [
                [$drop],
                [self::add('x', 1, 'drop', self::MISSING), ['op' => 'move', 'id' => 'a', 'to' => 1]],
                ['drop', 'a', 'b'],
            ],
            'a move between holders counts omissions at the destination only' => [
                [$drop, TreeFixture::item('c')],
                [$missing, ['op' => 'move', 'id' => 'b', 'in' => '', 'to' => 1], self::add('y', 1, 'drop')],
                ['b', 'drop', 'a', 'y', 'c'],
            ],
            'removing a preceding sibling shifts the missing slot before the next addition' => [
                [$a, $b],
                [self::add('x', 1, '', self::MISSING), ['op' => 'remove', 'id' => 'a'], self::add('y', 1)],
                ['y', 'b'],
            ],
            'moving an omitted sibling transfers its slot to the new holder' => [
                [$drop, TreeFixture::item('c')],
                [$missing, ['op' => 'move', 'id' => 'x', 'in' => 'drop', 'to' => 0],
                    self::add('y', 1, 'drop'), self::add('z', 1)],
                ['drop', 'y', 'a', 'b', 'z', 'c'],
            ],
            'a later insertion into an added holder counts its surviving children' => [
                [$b],
                [self::add('drop', 0, '', self::ITEM + [
                    'sub' => 'drop', 'kids' => [['id' => 'x'] + self::MISSING, $a],
                ]), self::add('y', 1, 'drop')],
                ['drop', 'y', 'a', 'b'],
            ],
        ];
    }

    /**
     * @param list<array<string,mixed>> $regular
     * @param list<array<string,mixed>> $changes
     * @param list<string> $order
     */
    #[DataProvider('positions')]
    public function testReplayCountsOnlyTheRemainingSiblings(array $regular, array $changes, array $order): void
    {
        $fixture = new F();
        $file = F::file([F::menu($regular, ['campaigns' => [['name' => 'Sale', 'changes' => $changes]]])]);

        $fixture->import()->import($file, ['cat:outlet' => MissingLinkChoice::LeaveOut], 'admin');
        $stored = TreeFixture::parser()->parseChanges($fixture->versions->campaigns[0]['changes']);

        $tree = TreeFixture::changes()->apply($fixture->menus->inserted[0]['draft'], $stored);
        self::assertSame($order, $tree->getIds());
    }

    private static function withFilter(): F
    {
        return new F([new BlockKindFake('filter', ['cat', 'attr'], references: ['cat' => ['cat', 'root']])]);
    }

    /**
     * @param list<array<string,mixed>> $blocks
     */
    private static function offers(array $blocks): string
    {
        $column = self::add('offers', 0, 'home', ['k' => 'col', 'w' => 12, 'kids' => $blocks]);

        return F::file([F::menu([TreeFixture::item('home', ['sub' => 'mega'])], [
            'campaigns' => [['name' => 'Sale', 'changes' => [$column]]],
        ])]);
    }

    /**
     * @param array<string,mixed> $part
     * @return array<string,mixed>
     */
    private static function add(string $id, int $to, string $holder = '', array $part = self::ITEM): array
    {
        return ['op' => 'add', 'id' => $id, 'in' => $holder, 'to' => $to, 'part' => $part];
    }
}
