<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Visit;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\BlockKindFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\VisitFixture as V;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenDump;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use PHPUnit\Framework\TestCase;

/**
 * A menu prepared for a visit holds nothing inside a part it is not shown, and nothing that this leaves empty
 *
 * Every rule here is about the customer group: a guest (0) is shown what is for every group, Wholesale (2) also what
 * is for Wholesale.
 */
class PreparedMenuTest extends TestCase
{
    private function shop(): F
    {
        return (new F())->block(new BlockKindFake(
            'note',
            ['cond'],
            [],
            static fn (PartInterface $part): WrittenBlockInterface
                => (new WrittenFactoryFake())->block($part->getId(), $part->getId(), 'note', 'A note')
        ));
    }

    /**
     * A display rule that holds for Wholesale only
     *
     * @return array<string, mixed>
     */
    private static function wholesaleOnly(): array
    {
        return V::rule(V::condition('customer_group', '==', '2'));
    }

    /**
     * @param list<array<string, mixed>> $blocks
     * @return array<string, mixed>
     */
    private static function column(string $id, array $blocks): array
    {
        return ['id' => $id, 'k' => 'col', 'w' => 6, 'kids' => $blocks];
    }

    /**
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    private static function item(string $id, array $fields = []): array
    {
        return ['id' => $id, 'k' => 'item', 't' => ['*' => $id], 'link' => ['k' => 'none']] + $fields;
    }

    private static function prepared(WrittenMenuInterface $menu, VisitInterface $visit): WrittenMenuInterface
    {
        $menus = V::menuForVisit();

        return $menus->prepare($menu, $menus->variantOf($menu->getHead(), $visit));
    }

    private static function guest(): VisitInterface
    {
        return V::visits()->forNoPage(F::STORE, 0);
    }

    public function testNothingInsideAnItemWhoseRuleFailsIsInTheMenu(): void
    {
        $menu = $this->shop()->write([
            self::item('i_trade', ['cond' => self::wholesaleOnly(), 'sub' => 'mega', 'kids' => [
                self::column('c_1', [['id' => 'b_1', 'k' => 'note']]),
            ]]),
            self::item('i_all'),
        ]);

        self::assertSame(['i_all'], WrittenDump::keys(self::prepared($menu, self::guest())));
    }

    public function testAColumnIsLeftOutWhenEveryOneOfItsBlocksFailsItsRule(): void
    {
        $menu = $this->shop()->write([
            self::item('i_a', ['sub' => 'mega', 'kids' => [
                self::column('c_1', [
                    ['id' => 'b_1', 'k' => 'note', 'cond' => self::wholesaleOnly()],
                    ['id' => 'b_2', 'k' => 'note', 'cond' => V::rule(V::condition('customer_group', '==', '3'))],
                ]),
                self::column('c_2', [['id' => 'b_3', 'k' => 'note']]),
            ]]),
        ]);

        self::assertSame(['i_a', 'c_2', 'b_3'], WrittenDump::keys(self::prepared($menu, self::guest())));
        self::assertSame(
            ['i_a', 'c_1', 'b_1', 'c_2', 'b_3'],
            WrittenDump::keys(self::prepared($menu, V::visits()->forNoPage(F::STORE, 2)))
        );
    }

    public function testAnItemWhosePanelLostEveryColumnStaysAsALinkWithoutASubmenu(): void
    {
        $menu = $this->shop()->write([
            self::item('i_a', ['sub' => 'mega', 'kids' => [
                self::column('c_1', [['id' => 'b_1', 'k' => 'note', 'cond' => self::wholesaleOnly()]]),
            ]]),
        ]);

        $entries = WrittenDump::menu(self::prepared($menu, self::guest()))['entries'];

        self::assertIsArray($entries);
        self::assertCount(1, $entries);
        self::assertIsArray($entries[0]);
        self::assertSame('i_a', $entries[0]['title']);
        self::assertNull($entries[0]['submenu']);
    }

    public function testAnItemAndAColumnThatLostAPartToARuleKeepTheirOwnDesign(): void
    {
        $menu = $this->shop()->write([
            self::item('i_a', ['sub' => 'mega', 'ds' => ['c' => '#ffffff', 'bg' => '#a13a1c'], 'kids' => [
                self::column('c_1', [
                    ['id' => 'b_1', 'k' => 'note'],
                    ['id' => 'b_2', 'k' => 'note', 'cond' => self::wholesaleOnly()],
                ]) + ['ds' => ['bg' => '#f3eee6']],
            ]]),
        ]);

        $entry = self::prepared($menu, self::guest())->getEntries()[0];
        $column = $entry->getSubmenu()?->getColumns()[0];

        self::assertSame(['i_a', 'c_1', 'b_1'], WrittenDump::keys(self::prepared($menu, self::guest())));
        self::assertSame(['c' => '#ffffff', 'bg' => '#a13a1c'], $entry->getDesign()?->getValues());
        self::assertSame(['bg' => '#f3eee6'], $column?->getDesign()?->getValues());
    }

    public function testATabWhoseEveryBlockFailsItsRuleIsKeptForItsOwnLink(): void
    {
        $menu = $this->shop()
            ->category(10, F::ROOT, 'Women')->stocked(10)
            ->category(20, 10, 'Dresses')->stocked(20)
            ->write([
                ['id' => 'i_women', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 10], 'sub' => 'tabs',
                    'src' => ['k' => 'cat', 'id' => 10], 'kids' => [
                        ['id' => 'c_1', 'k' => 'col', 'w' => 12, 'kids' => [
                            ['id' => 'b_1', 'k' => 'note', 'cond' => self::wholesaleOnly()],
                        ]],
                    ]],
            ]);

        $tabs = self::prepared($menu, self::guest())->getEntries()[0]->getSubmenu()?->getTabs() ?? [];
        $wholesaleTabs = self::prepared($menu, V::visits()->forNoPage(F::STORE, 2))
            ->getEntries()[0]->getSubmenu()?->getTabs() ?? [];

        self::assertCount(1, $tabs);
        self::assertSame('Dresses', $tabs[0]->getTitle());
        self::assertSame([], $tabs[0]->getColumns());
        self::assertCount(1, $wholesaleTabs);
        self::assertCount(1, $wholesaleTabs[0]->getColumns());
    }
}
