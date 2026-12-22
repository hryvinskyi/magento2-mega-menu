<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Tree;

use Hryvinskyi\MegaMenu\Model\Tree\FieldChanges;
use Hryvinskyi\MegaMenu\Model\Tree\StoredValueEquality;
use Hryvinskyi\MegaMenu\Model\Tree\TreeChangeList;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\BlockKindFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ChangeListFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\FieldChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeChangeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The changes between two versions of a menu name each part added, removed, moved or changed, where it stands, and
 * for a changed part every field whose stored value differs, with its value before and after
 */
class TreeChangeListTest extends TestCase
{
    /**
     * @return array<string, array{
     *     list<array<string, mixed>>,
     *     list<array<string, mixed>>,
     *     list<array{string, string, string, int, list<array{string, mixed, mixed}>}>
     * }>
     */
    public static function changes(): array
    {
        $about = static fn (array $kids): array => F::item('i_about', ['sub' => 'drop', 'kids' => $kids]);
        $rule = ['type' => 'mega_menu/combine', 'aggregator' => 'all',
            'conditions' => [['type' => 'customer_group', 'attribute' => null, 'operator' => '!()',
                'value' => '2,3', 'is_value_processed' => null]]];
        $column = static fn (string $kind): array => F::item('i_bags', ['sub' => 'mega', 'kids' => [
            ['id' => 'c_1', 'k' => 'col', 'w' => 6, 'kids' => [['id' => 'b_1', 'k' => $kind, 'kids' => []]]],
        ]]);

        return [
            'an item added at the front of the bar stands first, held by nobody' => [
                [F::item('i_a'), F::item('i_b')],
                [F::item('i_new'), F::item('i_a'), F::item('i_b')],
                [['added', 'i_new', '', 0, []]],
            ],
            'a link added inside an item is held by the item, at its place among the item\'s children' => [
                [$about([F::item('i_ab1'), F::item('i_ab3')])],
                [$about([F::item('i_ab1'), F::item('i_ab4'), F::item('i_ab3')])],
                [['added', 'i_ab4', 'i_about', 1, []]],
            ],
            'a removed link stands where it stood in the first tree' => [
                [$about([F::item('i_ab1'), F::item('i_ab4'), F::item('i_ab3')])],
                [$about([F::item('i_ab1'), F::item('i_ab3')])],
                [['removed', 'i_ab4', 'i_about', 1, []]],
            ],
            'an item moved to the front of the bar stands where it stands in the second tree' => [
                [F::item('i_a'), F::item('i_b'), F::item('i_c'), F::item('i_d'), F::item('i_e')],
                [F::item('i_e'), F::item('i_a'), F::item('i_b'), F::item('i_c'), F::item('i_d')],
                [['moved', 'i_e', '', 0, []]],
            ],
            'a title changed in one store view is the one title field, with every store view before and after' => [
                [F::item('i_a', ['t' => ['*' => 'Sale', 'de' => 'Ausverkauf']])],
                [F::item('i_a', ['t' => ['*' => 'Sale', 'de' => 'Schlussverkauf']])],
                [['changed', 'i_a', '', 0, [
                    ['t', ['*' => 'Sale', 'de' => 'Ausverkauf'], ['*' => 'Sale', 'de' => 'Schlussverkauf']],
                ]]],
            ],
            'a display rule given to an item that had none is the one rule field, absent before' => [
                [F::item('i_gift')],
                [F::item('i_gift', ['cond' => $rule])],
                [['changed', 'i_gift', '', 0, [['cond', null, $rule]]]],
            ],
            'three fields changed beside a kept one: the second tree\'s fields in order, then those it dropped' => [
                [F::item('i_a', ['t' => ['*' => 'Sale'], 'badge' => 'New'])],
                [['id' => 'i_a', 'k' => 'item', 'link' => ['k' => 'url', 'u' => '/sale'], 't' => ['*' => 'Sale'],
                    'hl' => true]],
                [['changed', 'i_a', '', 0, [
                    ['link', ['k' => 'none'], ['k' => 'url', 'u' => '/sale']],
                    ['hl', null, true],
                    ['badge', 'New', null],
                ]]],
            ],
            'a block whose kind changed names the kind as the field k, held by its column' => [
                [$column('links')],
                [$column('note')],
                [['changed', 'b_1', 'c_1', 0, [['k', 'links', 'note']]]],
            ],
        ];
    }

    /**
     * @param list<array<string, mixed>> $from
     * @param list<array<string, mixed>> $to
     * @param list<array{string, string, string, int, list<array{string, mixed, mixed}>}> $expected
     */
    #[DataProvider('changes')]
    public function testListsEachChangeWithWhereItStandsAndItsFields(array $from, array $to, array $expected): void
    {
        $parser = F::parser([new BlockKindFake('note', ['t'], ['link'])]);
        $factory = new ChangeListFactoryFake();
        $list = new TreeChangeList(F::diff(), new FieldChanges($factory, new StoredValueEquality()), $factory);

        $changes = $list->between($parser->parse(F::menu($from)), $parser->parse(F::menu($to)));

        self::assertSame($expected, array_map(self::listed(...), $changes));
    }

    /**
     * @param TreeChangeInterface $change
     * @return array{string, string, string, int, list<array{string, mixed, mixed}>}
     */
    private static function listed(TreeChangeInterface $change): array
    {
        return [
            $change->getKind()->value,
            $change->getPartId(),
            $change->getHolderId(),
            $change->getPosition(),
            array_map(
                static fn (FieldChangeInterface $field): array => [
                    $field->getField(),
                    $field->getBefore(),
                    $field->getAfter(),
                ],
                $change->getFieldChanges()
            ),
        ];
    }
}
