<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Tree;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A campaign's changes are laid over whatever the regular menu is at the time, and never break it
 */
class TreeChangesTest extends TestCase
{
    public function testACampaignFollowsTheRegularMenuAndPassesOverAPartThatIsGone(): void
    {
        $parser = F::parser();
        $campaign = $parser->parseChanges(F::json([
            ['op' => 'set', 'id' => 'i_sale', 't' => ['*' => 'Black Friday']],
            ['op' => 'set', 'id' => 'i_gifts', 't' => ['*' => 'Gift ideas']],
            ['op' => 'move', 'id' => 'i_sale', 'to' => 0],
        ]));
        $regular = $parser->parse(F::menu([
            F::item('i_home', ['t' => ['*' => 'Home']]),
            F::item('i_women', ['t' => ['*' => 'Women']]),
            F::item('i_new', ['t' => ['*' => 'New in']]),
            F::item('i_sale', ['t' => ['*' => 'Sale'], 'badge' => '-30%']),
        ]));
        $before = $parser->print($regular);

        $live = F::changes()->apply($regular, $campaign);

        self::assertSame($parser->print($parser->parse(F::menu([
            F::item('i_sale', ['t' => ['*' => 'Black Friday'], 'badge' => '-30%']),
            F::item('i_home', ['t' => ['*' => 'Home']]),
            F::item('i_women', ['t' => ['*' => 'Women']]),
            F::item('i_new', ['t' => ['*' => 'New in']]),
        ]))), $parser->print($live));
        self::assertSame($before, $parser->print($regular), 'The regular tree is left as it was.');
    }

    public function testAMovePastTheEndPutsThePartLast(): void
    {
        $parser = F::parser();
        $regular = $parser->parse(F::menu([F::item('i_a'), F::item('i_b'), F::item('i_c')]));

        $live = F::changes()->apply($regular, $parser->parseChanges('[{"op":"move","id":"i_a","to":10}]'));

        self::assertSame(['i_b', 'i_c', 'i_a'], $live->getIds());
    }

    public function testAChangeThatWouldLeaveThePartInvalidIsPassedOverAndTheNextIsApplied(): void
    {
        $parser = F::parser();
        $regular = $parser->parse(F::menu([
            F::item('i_p', ['sub' => 'mega', 'kids' => [['id' => 'c_1', 'k' => 'col', 'w' => 6, 'kids' => []]]]),
        ]));
        $campaign = $parser->parseChanges(F::json([
            ['op' => 'set', 'id' => 'c_1', 'w' => 13],
            ['op' => 'set', 'id' => 'c_1', 'hide' => ['a' => ['xs' => true]]],
        ]));

        $live = F::changes()->apply($regular, $campaign);

        self::assertSame($parser->print($parser->parse(F::menu([
            F::item('i_p', ['sub' => 'mega', 'kids' => [
                ['id' => 'c_1', 'k' => 'col', 'w' => 6, 'hide' => ['a' => ['xs' => true]], 'kids' => []],
            ]]),
        ]))), $parser->print($live));
    }

    public function testAPartACampaignReplacesStaysAsTheRegularMenuHasItWhenItsReplacementCannotBePlaced(): void
    {
        $parser = F::parser();
        $regular = $parser->parse(F::menu([
            F::item('i_sale', ['t' => ['*' => 'Sale']]),
            F::item('i_new', ['t' => ['*' => 'New in']]),
            F::item('i_gone'),
        ]));
        $replacing = static fn (string $id, string $holder): array => [
            ['op' => 'remove', 'id' => $id],
            ['op' => 'add', 'id' => $id, 'in' => $holder, 'to' => 0,
                'part' => array_diff_key(F::item($id, ['t' => ['*' => 'Campaign']]), ['id' => true])],
        ];

        $live = F::changes()->apply($regular, $parser->parseChanges(F::json([
            ...$replacing('i_sale', 'i_no_longer_there'),
            ...$replacing('i_new', ''),
            ['op' => 'remove', 'id' => 'i_gone'],
        ])));

        self::assertSame($parser->print($parser->parse(F::menu([
            F::item('i_new', ['t' => ['*' => 'Campaign']]),
            F::item('i_sale', ['t' => ['*' => 'Sale']]),
        ]))), $parser->print($live));
    }

    public function testAChangeKeepsThePartsOwnDesignSetsANewOneAndIsPassedOverWhenTheDesignIsNotOne(): void
    {
        $parser = F::parser();
        $regular = $parser->parse(F::menu([
            F::item('i_sale', ['t' => ['*' => 'Sale'], 'ds' => ['bg' => '#a13a1c']]),
            F::item('i_new', ['t' => ['*' => 'New in'], 'ds' => ['bg' => '#a13a1c']]),
        ]));
        $campaign = $parser->parseChanges(F::json([
            ['op' => 'set', 'id' => 'i_sale', 't' => ['*' => 'Black Friday']],
            ['op' => 'set', 'id' => 'i_new', 'ds' => ['bg' => '#231F1A', 'fw' => 700]],
            ['op' => 'set', 'id' => 'i_new', 'ds' => ['fs' => 17]],
        ]));

        $live = F::changes()->apply($regular, $campaign);

        self::assertSame($parser->print($parser->parse(F::menu([
            F::item('i_sale', ['t' => ['*' => 'Black Friday'], 'ds' => ['bg' => '#a13a1c']]),
            F::item('i_new', ['t' => ['*' => 'New in'], 'ds' => ['bg' => '#231f1a', 'fw' => 700]]),
        ]))), $parser->print($live));
    }

    /**
     * @return array<string, array{list<array<string, mixed>>, list<array<string, mixed>>, list<array{string, string}>}>
     */
    public static function campaignEdits(): array
    {
        $dropdown = static fn (string $id, array $kids, string $title = ''): array
            => F::item($id, ['sub' => 'drop'] + ($title === '' ? [] : ['t' => ['*' => $title]]) + ['kids' => $kids]);

        return [
            'a title changed in one store view is one set' => [
                [F::item('i_a', ['t' => ['*' => 'Sale', 'de' => 'Ausverkauf']]), F::item('i_b')],
                [F::item('i_a', ['t' => ['*' => 'Sale', 'de' => 'Schlussverkauf']]), F::item('i_b')],
                [['set', 'i_a']],
            ],
            'a badge taken away is a set that takes the field away' => [
                [F::item('i_a', ['badge' => 'New'])],
                [F::item('i_a')],
                [['set', 'i_a']],
            ],
            'a design given to one part and taken away from another is a set of each' => [
                [F::item('i_a', ['ds' => ['fs' => 18]]), F::item('i_b')],
                [F::item('i_a'), F::item('i_b', ['ds' => ['bg' => '#a13a1c']])],
                [['set', 'i_a'], ['set', 'i_b']],
            ],
            'an item moved to the front of the bar is one move' => [
                [F::item('i_a'), F::item('i_b'), F::item('i_c')],
                [F::item('i_c'), F::item('i_a'), F::item('i_b')],
                [['move', 'i_c']],
            ],
            'an item moved from the bar into a dropdown is one move into the item that opens it' => [
                [$dropdown('i_about', [F::item('i_x')]), F::item('i_a')],
                [$dropdown('i_about', [F::item('i_x'), F::item('i_a')])],
                [['move', 'i_a']],
            ],
            'an item added with a child is one add that carries the child' => [
                [F::item('i_a')],
                [F::item('i_a'), $dropdown('i_n', [F::item('i_n1')])],
                [['add', 'i_n']],
            ],
            'an item added around one the bar had is the add, then the move into it' => [
                [F::item('i_a'), F::item('i_b')],
                [F::item('i_a'), $dropdown('i_n', [F::item('i_b')])],
                [['add', 'i_n'], ['move', 'i_b']],
            ],
            'a removed item is one remove' => [
                [F::item('i_a'), F::item('i_b')],
                [F::item('i_a')],
                [['remove', 'i_b']],
            ],
            'an item taken out of a dropdown that is removed moves before the dropdown goes' => [
                [$dropdown('i_d', [F::item('i_x')])],
                [F::item('i_x')],
                [['move', 'i_x'], ['remove', 'i_d']],
            ],
            'the deepest dropdown goes before its ancestor moves one level deeper' => [
                [$dropdown('a', [$dropdown('b', [$dropdown('c', [])])]), $dropdown('d', [])],
                [$dropdown('d', [$dropdown('a', [$dropdown('b', [])])])],
                [['remove', 'c'], ['move', 'a']],
            ],
            'a link leaves the deepest dropdown before its removal makes room for the move' => [
                [$dropdown('a', [$dropdown('b', [$dropdown('c', [F::item('x')])])]), $dropdown('d', [])],
                [$dropdown('d', [$dropdown('a', [$dropdown('b', [])])]), F::item('x')],
                [['move', 'x'], ['remove', 'c'], ['move', 'a']],
            ],
            'the deepest dropdown moves out intact before its ancestor moves down' => [
                [$dropdown('a', [$dropdown('b', [$dropdown('c', [])])]), $dropdown('d', [])],
                [$dropdown('d', [$dropdown('a', [$dropdown('b', [])])]), $dropdown('c', [])],
                [['move', 'c'], ['move', 'a']],
            ],
            'an item whose submenu changed is removed and added again' => [
                [F::item('i_p', ['t' => ['*' => 'About']])],
                [$dropdown('i_p', [F::item('i_q')], 'About')],
                [['remove', 'i_p'], ['add', 'i_p']],
            ],
            'nothing changed is no change' => [
                [F::item('i_a')],
                [F::item('i_a')],
                [],
            ],
        ];
    }

    /**
     * @param list<array<string, mixed>> $regular
     * @param list<array<string, mixed>> $edited
     * @param list<array{string, string}> $expected
     */
    #[DataProvider('campaignEdits')]
    public function testTheChangesWorkedOutFromAnEditedTreeGiveItBackLaidOverTheRegularMenu(
        array $regular,
        array $edited,
        array $expected
    ): void {
        $parser = F::parser();
        $regularTree = $parser->parse(F::menu($regular));
        $editedTree = $parser->parse(F::menu($edited));

        $changes = F::campaignChanges()->between($regularTree, $editedTree);
        $stored = $parser->parseChanges($parser->printChanges($changes));

        self::assertSame(
            [$expected, $parser->print($editedTree)],
            [
                array_map(
                    static fn (ChangeInterface $change): array => [$change->getOperation(), $change->getPartId()],
                    $changes
                ),
                $parser->print(F::changes()->apply($regularTree, $stored)),
            ]
        );
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function changesPassedOver(): array
    {
        $item = ['k' => 'item', 'link' => ['k' => 'none']];

        return [
            'an add into a holder that is gone' => [
                ['op' => 'add', 'id' => 'i_n', 'in' => 'i_gone', 'to' => 0, 'part' => $item],
            ],
            'an add of a part the tree has already' => [
                ['op' => 'add', 'id' => 'i_x', 'in' => '', 'to' => 0, 'part' => $item],
            ],
            'an add of a part that cannot stand where it is added' => [
                ['op' => 'add', 'id' => 'c_n', 'in' => '', 'to' => 0, 'part' => ['k' => 'col', 'w' => 6]],
            ],
            'a remove of a part that is gone' => [
                ['op' => 'remove', 'id' => 'i_gone'],
            ],
            'a move of a part that is gone' => [
                ['op' => 'move', 'id' => 'i_gone', 'to' => 0],
            ],
            'a move into a holder that is gone' => [
                ['op' => 'move', 'id' => 'i_a', 'to' => 0, 'in' => 'i_gone'],
            ],
            'a move into a place the part cannot stand' => [
                ['op' => 'move', 'id' => 'i_a', 'to' => 0, 'in' => 'c_1'],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $change
     */
    #[DataProvider('changesPassedOver')]
    public function testAChangeWhosePlaceIsGoneOrRefusedIsPassedOverAndTheNextIsApplied(array $change): void
    {
        $parser = F::parser();
        $menu = static fn (string $title): string => F::menu([
            F::item('i_a', ['t' => ['*' => $title]]),
            F::item('i_about', ['sub' => 'drop', 'kids' => [F::item('i_x')]]),
            F::item('i_p', ['sub' => 'mega', 'kids' => [['id' => 'c_1', 'k' => 'col', 'w' => 6, 'kids' => []]]]),
        ]);

        $live = F::changes()->apply(
            $parser->parse($menu('Sale')),
            $parser->parseChanges(F::json([$change, ['op' => 'set', 'id' => 'i_a', 't' => ['*' => 'Black Friday']]]))
        );

        self::assertSame($parser->print($parser->parse($menu('Black Friday'))), $parser->print($live));
    }

    public function testStoredChangesComeBackAsTheyWereSaved(): void
    {
        $stored = F::json([
            ['op' => 'set', 'id' => 'i_sale', 't' => ['*' => 'Black Friday', 'de' => 'Schwarzer Freitag']],
            ['op' => 'move', 'id' => 'i_sale', 'to' => 0],
            ['op' => 'move', 'id' => 'i_sale', 'to' => 1, 'in' => 'i_about'],
            ['op' => 'add', 'id' => 'i_n', 'in' => '', 'to' => 2, 'part' => [
                'k' => 'item', 'link' => ['k' => 'none'], 'sub' => 'drop',
                'kids' => [['id' => 'i_n1', 'k' => 'item', 'link' => ['k' => 'none']]],
            ]],
            ['op' => 'remove', 'id' => 'i_old'],
        ]);
        $parser = F::parser();

        self::assertSame($stored, $parser->printChanges($parser->parseChanges($stored)));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function faults(): array
    {
        return [
            'changes that are not a list' => ['{"op":"move","id":"i_a","to":0}', ''],
            'an operation nobody registered' => ['[{"op":"hide","id":"i_a"}]', '[0].op'],
            'a change without the part it applies to' => [
                '[{"op":"move","id":"i_a","to":0},{"op":"set","t":{"*":"Sale"}}]',
                '[1].id',
            ],
            'a move without a position' => ['[{"op":"move","id":"i_a"}]', '[0].to'],
            'a move to a position before the first' => ['[{"op":"move","id":"i_a","to":-1}]', '[0].to'],
            'a move that also sets a title' => ['[{"op":"move","id":"i_a","to":0,"t":{"*":"Sale"}}]', '[0].t'],
            'a set of the kind' => ['[{"op":"set","id":"i_a","k":"col"}]', '[0].k'],
            'a set of the children' => ['[{"op":"set","id":"i_a","kids":[]}]', '[0].kids'],
            'a set of the submenu' => ['[{"op":"set","id":"i_a","sub":"mega"}]', '[0].sub'],
            'a move into a holder that is not named by a text' => [
                '[{"op":"move","id":"i_a","to":0,"in":5}]',
                '[0].in',
            ],
            'an add without the part it adds' => ['[{"op":"add","id":"i_n","in":"","to":0}]', '[0].part'],
            'an add whose part names an identifier of its own' => [
                '[{"op":"add","id":"i_n","in":"","to":0,"part":{"id":"i_m","k":"item","link":{"k":"none"}}}]',
                '[0].part.id',
            ],
            'a remove that also sets a title' => ['[{"op":"remove","id":"i_a","t":{"*":"Sale"}}]', '[0].t'],
        ];
    }

    #[DataProvider('faults')]
    public function testAFaultyChangeIsRefusedWithItsPlace(string $stored, string $path): void
    {
        try {
            F::parser()->parseChanges($stored);
        } catch (InvalidTreeException $e) {
            self::assertSame($path, $e->getPath());

            return;
        }

        self::fail('The changes were read.');
    }
}
