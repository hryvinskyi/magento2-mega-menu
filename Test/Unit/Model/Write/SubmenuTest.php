<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Write;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\BlockKindFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What opens under an item; the block kind `note` writes a block, the block kind `gone` is never written
 */
class SubmenuTest extends TestCase
{
    private function shop(): F
    {
        return (new F())
            ->category(10, F::ROOT, 'Women')->stocked(10)
            ->category(20, 10, 'Dresses')->stocked(20)
            ->block(new BlockKindFake('note', [], [], static fn (PartInterface $part): WrittenBlockInterface
                => (new WrittenFactoryFake())->block($part->getId(), $part->getId(), 'note', 'A note')))
            ->block(new BlockKindFake('gone'));
    }

    /**
     * @param string $id
     * @param string $title
     * @param array<string,mixed> $fields
     * @return array<string, mixed>
     */
    private static function item(string $id, string $title, array $fields = []): array
    {
        return ['id' => $id, 'k' => 'item', 't' => ['*' => $title], 'link' => ['k' => 'none']] + $fields;
    }

    public function testADropdownHoldsItemsDropdownsAndTheEntriesOfAGroupInOrder(): void
    {
        $entries = $this->shop()->write([self::item('i_a', 'A', ['sub' => 'drop', 'kids' => [
            self::item('i_b', 'B', ['sub' => 'drop', 'kids' => [self::item('i_c', 'C')]]),
            ['id' => 'g_w', 'k' => 'cats', 'root' => ['k' => 'cat', 'id' => 10]],
        ]])])->getEntries();

        $dropdown = $entries[0]->getSubmenu();
        self::assertSame('dropdown', $dropdown?->getKind());
        self::assertSame(['B', 'Dresses'], F::titles($dropdown->getEntries()));
        $inner = $dropdown->getEntries()[0]->getSubmenu();
        self::assertSame('dropdown', $inner?->getKind());
        self::assertSame(['C'], F::titles($inner->getEntries()));
    }

    public function testAPanelHoldsTheColumnsThatKeepABlockWithTheirWidthsAndHiddenScreens(): void
    {
        $entries = $this->shop()->write([self::item('i_a', 'A', ['sub' => 'mega', 'w' => 'full', 'kids' => [
            ['id' => 'c_1', 'k' => 'col', 'w' => 4, 'kids' => [['id' => 'b_1', 'k' => 'gone']]],
            ['id' => 'c_2', 'k' => 'col', 'w' => 8,
                'bw' => ['a' => ['l' => 6, 'xl' => 4]], 'hide' => ['a' => ['xs' => true]],
                'kids' => [['id' => 'b_2', 'k' => 'gone'], ['id' => 'b_3', 'k' => 'note']]],
        ]])])->getEntries();

        $panel = $entries[0]->getSubmenu();
        self::assertSame('panel', $panel?->getKind());
        self::assertTrue($panel->isFullWidth());
        self::assertSame(['c_2'], array_map(static fn (WrittenColumnInterface $column): string
            => $column->getKey(), $panel->getColumns()));
        $column = $panel->getColumns()[0];
        self::assertSame(8, $column->getWidth());
        self::assertSame(['a' => ['l' => 6, 'xl' => 4]], $column->getWidths());
        self::assertSame(['a' => ['xs']], $column->getHidden());
        self::assertSame(['b_3'], array_map(static fn (WrittenBlockInterface $block): string
            => $block->getKey(), $column->getBlocks()));
    }

    public function testAPersonEditingTheMenuIsShownTheColumnsWithNoBlockYetAndTheBlocksWithNothingToShow(): void
    {
        $columns = [
            ['id' => 'c_new', 'k' => 'col', 'w' => 4, 'kids' => []],
            ['id' => 'c_links', 'k' => 'col', 'w' => 8, 'kids' => [
                ['id' => 'b_links', 'k' => 'links', 't' => ['*' => 'Links'], 'kids' => []],
            ]],
        ];
        $kids = [
            self::item('i_a', 'A', ['sub' => 'mega', 'kids' => $columns]),
            self::item('i_b', 'B', ['sub' => 'tabs', 'src' => ['k' => 'cat', 'id' => 10], 'kids' => [
                ['id' => 'c_tab', 'k' => 'col', 'w' => 12, 'kids' => []],
            ]]),
        ];

        [$panel, $tabs] = $this->shop()->writeEdited($kids)->getEntries();
        $edited = $panel->getSubmenu()?->getColumns() ?? [];
        self::assertSame(['c_new', 'c_links'], self::partsOf($edited));
        $empty = $edited[1]->getBlocks()[0] ?? null;
        self::assertSame(
            ['b_links', WrittenBlockInterface::NOTHING, 'Links'],
            [$empty?->getPartId(), $empty?->getKind(), $empty?->getTitle()]
        );
        $tab = $tabs->getSubmenu()?->getTabs()[0] ?? null;
        self::assertSame(['c_tab'], self::partsOf($tab?->getColumns() ?? []));

        [$panel, $tabs] = $this->shop()->write($kids)->getEntries();
        self::assertNull($panel->getSubmenu());
        self::assertSame([], $tabs->getSubmenu()?->getTabs()[0]?->getColumns());
    }

    /**
     * @param list<WrittenColumnInterface> $columns
     * @return list<string>
     */
    private static function partsOf(array $columns): array
    {
        return array_map(static fn (WrittenColumnInterface $column): string => $column->getPartId(), $columns);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function submenusLeftEmpty(): array
    {
        return [
            'a dropdown whose every item is left out' => [[
                'sub' => 'drop',
                'kids' => [['id' => 'i_gone', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 99]]],
            ]],
            'a panel whose only block is left out' => [[
                'sub' => 'mega',
                'kids' => [['id' => 'c_1', 'k' => 'col', 'w' => 12, 'kids' => [['id' => 'b_1', 'k' => 'gone']]]],
            ]],
            'tabs over a category with nothing to buy below it' => [[
                'sub' => 'tabs',
                'src' => ['k' => 'cat', 'id' => 20],
                'kids' => [['id' => 'c_1', 'k' => 'col', 'w' => 12, 'kids' => [['id' => 'b_1', 'k' => 'note']]]],
            ]],
        ];
    }

    /**
     * @param array<string,mixed> $fields
     */
    #[DataProvider('submenusLeftEmpty')]
    public function testAnItemWhoseSubmenuEndsWithNothingInItStaysAPlainLink(array $fields): void
    {
        $menu = $this->shop()->write([self::item('i_a', 'A', $fields)]);

        self::assertSame(['A'], F::titles($menu->getEntries()));
        self::assertNull($menu->getEntries()[0]->getSubmenu());
        self::assertFalse($menu->getHead()->hasSubmenus());
    }
}
