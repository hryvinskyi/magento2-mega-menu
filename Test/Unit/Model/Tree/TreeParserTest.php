<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Tree;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The stored form of a menu's tree is read strictly, every fault refused with its place, and printed back as saved
 */
class TreeParserTest extends TestCase
{
    private const STORED_MENU = <<<'JSON'
{"v": 1, "kids": [
  {"id": "i_new", "k": "item", "t": {"*": "New in", "Outlet_DE": "Neu"}, "link": {"k": "cat", "id": 21}, "sub": "none",
   "ds": {"ic": {"k": "icon", "v": "auto_awesome", "pos": "before"}}},
  {"id": "i_bags", "k": "item", "link": {"k": "cat", "id": 12}, "sub": "mega", "w": "full",
   "badge": "New", "hl": true, "cond": null,
   "hide": {"a": {"phone": true, "xs": true, "2xl": true}, "b": {"phone": true}},
   "ds": {"c": "#ffffff", "bg": "#a13a1c", "ch": "#ffffff", "bgh": "#7d2b13", "px": 16, "r": 999, "fw": 600,
          "ic": {"k": "img", "v": "wysiwyg/bags.jpg", "pos": "above"}, "panel": {"bg": "#fbf8f3", "gap": 16}},
   "kids": [
     {"id": "c_b1", "k": "col", "w": 3, "bw": {"a": {"l": 4, "xl": 3}}, "hide": {"a": {"xl": true}},
      "ds": {"bg": "#f3eee6", "px": 16, "py": 16, "r": 6, "line": true},
      "kids": [{"id": "b_care", "k": "links", "t": {"*": "Looking after it", "de": "Pflege"},
                "kids": [{"id": "l_care", "k": "link", "link": {"k": "cms", "id": "care-guide"}}]}]}
   ]},
  {"id": "i_women", "k": "item", "link": {"k": "cat", "id": 3}, "sub": "tabs", "src": {"k": "cat", "id": 3},
   "kids": [{"id": "c_t1", "k": "col", "w": 12, "kids": []}]},
  {"id": "g_top", "k": "cats", "root": {"k": "root"}, "rest": true, "depth": 2, "sort": "pos", "hideEmpty": true,
   "ds": {"c": "#231f1a", "fs": 13, "tt": "caps", "r": 6}}
]}
JSON;

    public function testAStoredMenuComesBackAsItWasSaved(): void
    {
        $parser = F::parser();

        $printed = $parser->print($parser->parse(self::STORED_MENU));

        self::assertSame(F::json((array)json_decode(self::STORED_MENU, true)), $printed);
    }

    public function testAMenuIsPrintedInTheFixedOrderWithItsRulesInTheExpressionBlocksForm(): void
    {
        $parser = F::parser();
        $written = '{"kids":[{"hide":{"a":{"xs":true}},'
            . '"cond":{"conditions":[{"value":"4","operator":"==","type":"customer_group"}],"aggregator":"all",'
            . '"type":"mega_menu/combine"},"link":{"k":"url","u":"/sale/größe"},"k":"item","t":{"*":"Größe"},'
            . '"id":"i_sale"}],"v":1}';

        $printed = $parser->print($parser->parse($written));

        self::assertSame(
            '{"v":1,"kids":[{"id":"i_sale","k":"item","t":{"*":"Größe"},"link":{"k":"url","u":"/sale/größe"},'
            . '"cond":{"type":"mega_menu/combine","aggregator":"all","conditions":[{"type":"customer_group",'
            . '"attribute":null,"operator":"==","value":"4","is_value_processed":null}]},"hide":{"a":{"xs":true}}}]}',
            $printed
        );
    }

    public function testAnEmptiedPartOfAnOwnDesignIsDroppedAndAColourIsKeptInSmallLetters(): void
    {
        $parser = F::parser();

        $printed = $parser->print($parser->parse(F::menu([
            F::item('i_a', ['ds' => ['c' => '', 'panel' => []]]),
            F::item('i_b', ['ds' => ['ic' => [], 'panel' => ['bg' => '#FBF8F3', 'gap' => null]]]),
        ])));

        self::assertSame(
            F::menu([F::item('i_a'), F::item('i_b', ['ds' => ['panel' => ['bg' => '#fbf8f3']]])]),
            $printed
        );
    }

    public function testAMenuOfTwoThousandPartsIsRead(): void
    {
        $kids = [];
        for ($n = 1; $n <= 2000; $n++) {
            $kids[] = F::item('i' . $n);
        }

        self::assertCount(2000, F::parser()->parse(F::menu($kids))->getIds());
    }

    public function testAMenuOfExactlyTwoMegabytesIsRead(): void
    {
        $menu = F::menu([F::item('i_a')]);

        $tree = F::parser()->parse(str_pad($menu, 2 * 1024 * 1024, ' '));

        self::assertSame(['i_a'], $tree->getIds());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function faults(): array
    {
        $column = static fn (string $id, array $kids = [], array $fields = []): array
            => ['id' => $id, 'k' => 'col'] + $fields + ['w' => 6, 'kids' => $kids];
        $panel = static fn (array $columns): array => F::item('i_p', ['sub' => 'mega', 'kids' => $columns]);
        $links = static fn (array $kids, array $fields = []): array
            => ['id' => 'b_1', 'k' => 'links'] + $fields + ['kids' => $kids];
        $dropdown = static fn (string $id, array $kids): array => F::item($id, ['sub' => 'drop', 'kids' => $kids]);
        $deep = [];
        for ($n = 0; $n < 40; $n++) {
            $deep = [$deep];
        }
        $many = [];
        for ($n = 1; $n <= 2001; $n++) {
            $many[] = F::item('i' . $n);
        }
        $rule = static fn (string $operator): array => ['type' => 'mega_menu/combine', 'aggregator' => 'all',
            'conditions' => [['type' => 'customer_group', 'operator' => $operator, 'value' => '4']]];

        return [
            'broken JSON' => ['{"v": 1, "kids": [', ''],
            'a document over two megabytes' => [str_pad(F::menu([]), 2 * 1024 * 1024 + 1, ' '), ''],
            'a document nested deeper than the limit' => [F::menu([F::item('i_a', ['t' => $deep])]), ''],
            'a version written by a newer release' => [F::json(['v' => 2, 'kids' => []]), 'v'],
            'an identifier used twice' => [F::menu([F::item('i_a'), F::item('i_a')]), 'kids[1].id'],
            'an identifier with a forbidden character' => [F::menu([F::item('i a')]), 'kids[0].id'],
            'a kind nobody registered' => [F::menu([['id' => 'x_1', 'k' => 'slider']]), 'kids[0].k'],
            'a column at the top level' => [F::menu([$column('c_1')]), 'kids[0]'],
            'a link at the top level' => [
                F::menu([['id' => 'l_1', 'k' => 'link', 'link' => ['k' => 'none']]]),
                'kids[0]',
            ],
            'a block at the top level' => [F::menu([$links([])]), 'kids[0]'],
            'an item inside a column' => [
                F::menu([$panel([$column('c_1', [F::item('i_a')])])]),
                'kids[0].kids[0].kids[0]',
            ],
            'an item without a submenu that has children' => [
                F::menu([F::item('i_a', ['sub' => 'none', 'kids' => [F::item('i_b')]])]),
                'kids[0].kids',
            ],
            'an item with tabs and no source' => [F::menu([F::item('i_a', ['sub' => 'tabs'])]), 'kids[0].src'],
            'a submenu nobody registered' => [F::menu([F::item('i_a', ['sub' => 'carousel'])]), 'kids[0].sub'],
            'an item with a panel inside a dropdown' => [
                F::menu([$dropdown('i_a', [F::item('i_b', ['sub' => 'mega'])])]),
                'kids[0].kids[0].sub',
            ],
            'a dropdown four deep' => [
                F::menu([$dropdown('i_1', [$dropdown('i_2', [$dropdown('i_3', [$dropdown('i_4', [])])])])]),
                'kids[0].kids[0].kids[0].kids[0].sub',
            ],
            'an item without a link' => [F::menu([['id' => 'i_a', 'k' => 'item']]), 'kids[0].link'],
            'a column of width 0' => [F::menu([$panel([$column('c_1', [], ['w' => 0])])]), 'kids[0].kids[0].w'],
            'a column of width 13' => [F::menu([$panel([$column('c_1', [], ['w' => 13])])]), 'kids[0].kids[0].w'],
            'a width per screen of 13' => [
                F::menu([$panel([$column('c_1', [], ['bw' => ['a' => ['l' => 4, 'xl' => 13]]])])]),
                'kids[0].kids[0].bw.a.xl',
            ],
            'a breakpoint named only with digits' => [
                F::menu([F::item('i_a', ['hide' => ['a' => ['12' => true]]])]),
                'kids[0].hide.a.12',
            ],
            'a breakpoint named with a character outside lower-case letters and digits' => [
                F::menu([F::item('i_a', ['hide' => ['a' => ['x-l' => true]]])]),
                'kids[0].hide.a.x-l',
            ],
            'a title for a key that is not a store view code' => [
                F::menu([F::item('i_a', ['t' => ['*' => 'Sale', 'de-at' => 'Abverkauf']])]),
                'kids[0].t.de-at',
            ],
            'a screen hidden by something other than true' => [
                F::menu([F::item('i_a', ['hide' => ['b' => ['xs' => false]]])]),
                'kids[0].hide.b.xs',
            ],
            'a field an item does not declare' => [F::menu([F::item('i_a', ['colour' => 'red'])]), 'kids[0].colour'],
            'a field a column does not declare' => [
                F::menu([$panel([$column('c_1', [], ['badge' => 'New'])])]),
                'kids[0].kids[0].badge',
            ],
            'a field a link does not declare' => [
                F::menu([$panel([$column('c_1', [$links([
                    ['id' => 'l_1', 'k' => 'link', 'link' => ['k' => 'cms', 'id' => 'returns'], 'sub' => 'drop'],
                ])])])]),
                'kids[0].kids[0].kids[0].kids[0].sub',
            ],
            'a block its kind refuses' => [
                F::menu([$panel([$column('c_1', [$links([], ['colour' => 'red'])])])]),
                'kids[0].kids[0].kids[0].colour',
            ],
            'a title that is a number' => [F::menu([F::item('i_a', ['t' => 5])]), 'kids[0].t'],
            'a title longer than 255 characters' => [
                F::menu([F::item('i_a', ['t' => ['*' => 'Sale', 'de' => str_repeat('a', 256)]])]),
                'kids[0].t.de',
            ],
            'a badge longer than 40 characters' => [
                F::menu([F::item('i_a', ['badge' => str_repeat('a', 41)])]),
                'kids[0].badge',
            ],
            'a reference of a kind the field does not take' => [
                F::menu([['id' => 'i_a', 'k' => 'item', 'link' => ['k' => 'root']]]),
                'kids[0].link.k',
            ],
            'a reference its kind refuses' => [
                F::menu([['id' => 'i_a', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 'bags']]]),
                'kids[0].link.id',
            ],
            'a display rule the rule checker refuses' => [
                F::menu([F::item('i_a', ['cond' => $rule('>=')])]),
                'kids[0].cond.conditions[0].operator',
            ],
            'part 2001' => [F::menu($many), 'kids[2000]'],
        ];
    }

    #[DataProvider('faults')]
    public function testAFaultIsRefusedWithItsPlace(string $stored, string $path): void
    {
        try {
            F::parser()->parse($stored);
        } catch (InvalidTreeException $e) {
            self::assertSame($path, $e->getPath());

            return;
        }

        self::fail('The document was read.');
    }
}
