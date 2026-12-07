<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Tree;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\DifferenceInterface;
use PHPUnit\Framework\TestCase;

/**
 * The difference between two versions of a menu counts what a person changed, part by part, once each
 */
class TreeDiffTest extends TestCase
{
    public function testAnAddedItemARemovedLinkAMovedItemAndANewTitleAreFourChanges(): void
    {
        $live = [
            F::item('i_home', ['t' => ['*' => 'Home']]),
            F::item('i_women', ['sub' => 'drop', 'kids' => [F::item('i_dresses')]]),
            self::panel('i_bags', [self::link('l_care'), self::link('l_returns')]),
            F::item('i_sale', ['t' => ['*' => 'Sale']]),
        ];
        $draft = [
            F::item('i_home', ['t' => ['*' => 'Home page']]),
            F::item('i_women', ['sub' => 'drop', 'kids' => [
                F::item('i_dresses'),
                F::item('i_sale', ['t' => ['*' => 'Sale']]),
            ]]),
            self::panel('i_bags', [self::link('l_care')]),
            F::item('i_new'),
        ];

        $difference = self::between($live, $draft);

        self::assertSame(
            [['i_new'], ['l_returns'], ['i_sale'], ['i_home'], 4],
            self::lists($difference)
        );
    }

    public function testAnItemAddedWithAPanelInsideCountsOnce(): void
    {
        $difference = self::between([F::item('i_a')], [F::item('i_a'), self::panel('i_bags', [self::link('l_care')])]);

        self::assertSame([['i_bags'], [], [], [], 1], self::lists($difference));
    }

    public function testAnItemRemovedWithAPanelInsideCountsOnce(): void
    {
        $difference = self::between([F::item('i_a'), self::panel('i_bags', [self::link('l_care')])], [F::item('i_a')]);

        self::assertSame([[], ['i_bags'], [], [], 1], self::lists($difference));
    }

    public function testOneItemMovedPastFourOthersIsOneMove(): void
    {
        $difference = self::between(
            [F::item('i_a'), F::item('i_b'), F::item('i_c'), F::item('i_d'), F::item('i_e')],
            [F::item('i_b'), F::item('i_c'), F::item('i_d'), F::item('i_e'), F::item('i_a')]
        );

        self::assertSame([[], [], ['i_a'], [], 1], self::lists($difference));
    }

    public function testAPartMovedAndRetitledCountsTwice(): void
    {
        $difference = self::between(
            [F::item('i_a', ['t' => ['*' => 'Sale']]), F::item('i_b'), F::item('i_c')],
            [F::item('i_b'), F::item('i_c'), F::item('i_a', ['t' => ['*' => 'Black Friday']])]
        );

        self::assertSame([[], [], ['i_a'], ['i_a'], 2], self::lists($difference));
    }

    public function testTwoEqualTreesDifferByNothing(): void
    {
        $difference = self::between(
            [
                F::item('i_a', ['t' => ['*' => 'Sale', 'de' => 'Ausverkauf']]),
                self::panel('i_bags', [self::link('l_care')]),
            ],
            [
                F::item('i_a', ['t' => ['de' => 'Ausverkauf', '*' => 'Sale']]),
                self::panel('i_bags', [self::link('l_care')]),
            ]
        );

        self::assertSame([[], [], [], [], 0], self::lists($difference));
    }

    public function testReorderingTwoChildrenOfAColumnIsOneMove(): void
    {
        $column = static fn (array $blocks): array => F::item('i_bags', ['sub' => 'mega', 'kids' => [
            ['id' => 'c_1', 'k' => 'col', 'w' => 6, 'kids' => $blocks],
        ]]);
        $first = ['id' => 'b_1', 'k' => 'links', 'kids' => []];
        $second = ['id' => 'b_2', 'k' => 'links', 'kids' => []];

        $difference = self::between([$column([$first, $second])], [$column([$second, $first])]);

        self::assertCount(1, $difference->getMoved());
        self::assertSame(1, $difference->count());
    }

    /**
     * @param list<array<string, mixed>> $from
     * @param list<array<string, mixed>> $to
     * @return DifferenceInterface
     */
    private static function between(array $from, array $to): DifferenceInterface
    {
        $parser = F::parser();

        return F::diff()->between($parser->parse(F::menu($from)), $parser->parse(F::menu($to)));
    }

    /**
     * @param DifferenceInterface $difference
     * @return array{list<string>, list<string>, list<string>, list<string>, int}
     */
    private static function lists(DifferenceInterface $difference): array
    {
        return [
            $difference->getAdded(),
            $difference->getRemoved(),
            $difference->getMoved(),
            $difference->getChanged(),
            $difference->count(),
        ];
    }

    /**
     * An item whose panel has one column holding one links block
     *
     * @param string $id
     * @param list<array<string, mixed>> $links
     * @return array<string, mixed>
     */
    private static function panel(string $id, array $links): array
    {
        return F::item($id, ['sub' => 'mega', 'kids' => [
            ['id' => 'c_' . $id, 'k' => 'col', 'w' => 4, 'kids' => [
                ['id' => 'b_' . $id, 'k' => 'links', 'kids' => $links],
            ]],
        ]]);
    }

    /**
     * @param string $id
     * @return array<string, mixed>
     */
    private static function link(string $id): array
    {
        return ['id' => $id, 'k' => 'link', 'link' => ['k' => 'cms', 'id' => $id]];
    }
}
