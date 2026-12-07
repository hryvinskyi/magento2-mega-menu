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

    public function testStoredChangesComeBackAsTheyWereSaved(): void
    {
        $stored = F::json([
            ['op' => 'set', 'id' => 'i_sale', 't' => ['*' => 'Black Friday', 'de' => 'Schwarzer Freitag']],
            ['op' => 'move', 'id' => 'i_sale', 'to' => 0],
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
