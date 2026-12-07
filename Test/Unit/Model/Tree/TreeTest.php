<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Tree;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture as F;
use PHPUnit\Framework\TestCase;

/**
 * A tree finds any of its parts and the part that holds it, and reads a part's nested fields by type
 */
class TreeTest extends TestCase
{
    public function testATreeListsItsPartsDepthFirstAndFindsAPartAndItsHolder(): void
    {
        $tree = F::parser()->parse(F::menu([
            F::item('i_a', ['sub' => 'drop', 'kids' => [
                F::item('i_b', ['sub' => 'drop', 'kids' => [F::item('i_c')]]),
            ]]),
            F::item('i_d'),
        ]));

        self::assertSame(['i_a', 'i_b', 'i_c', 'i_d'], $tree->getIds());
        self::assertSame('i_c', $tree->find('i_c')?->getId());
        self::assertSame('i_b', $tree->parentOf('i_c')?->getId());
        self::assertNull($tree->parentOf('i_a'));
        self::assertNull($tree->find('i_x'));
        self::assertFalse($tree->isEmpty());
        self::assertTrue(F::parser()->parse(F::menu([]))->isEmpty());
    }

    public function testAPartsNestedObjectsAreReadAsValuesAndAnAbsentOneAsEmpty(): void
    {
        $tree = F::parser()->parse(F::menu([
            ['id' => 'g_1', 'k' => 'cats', 'root' => ['k' => 'cat', 'id' => 7], 'depth' => 2,
                'ov' => [
                    ['cat' => ['k' => 'cat', 'id' => 8], 'badge' => 'New', 'hide' => true],
                    ['cat' => ['k' => 'cat', 'id' => 9], 'badge' => 'Hot'],
                ]],
        ]));
        $values = $tree->find('g_1')?->getValues();

        self::assertNotNull($values);
        self::assertSame(7, $values->child('root')->number('id'));
        self::assertSame(['New', 'Hot'], array_map(
            static fn ($override): string => $override->text('badge'),
            $values->children('ov')
        ));
        self::assertTrue($values->children('ov')[0]->flag('hide'));
        self::assertSame(2, $values->number('depth'));
        self::assertSame(0, $values->number('max'));
        self::assertSame([], $values->child('src')->keys());
        self::assertSame([], $values->children('root'));
    }
}
