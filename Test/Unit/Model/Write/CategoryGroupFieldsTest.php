<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Write;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The fields of a category group, as a menu's document stores them
 */
class CategoryGroupFieldsTest extends TestCase
{
    /**
     * @param array<string,mixed> $fields
     * @return array<string, mixed>
     */
    private static function group(array $fields): array
    {
        return array_merge(['id' => 'g_1', 'k' => 'cats', 'root' => ['k' => 'root']], $fields);
    }

    public function testAGroupWithEveryFieldIsReadAndPrintedBack(): void
    {
        $stored = F::menu([[
            'id' => 'g_1', 'k' => 'cats', 't' => ['*' => 'Shop'], 'root' => ['k' => 'cat', 'id' => 3], 'rest' => true,
            'depth' => 2, 'sort' => 'count', 'hideEmpty' => true, 'viewAll' => true, 'show' => 'tiles', 'count' => true,
            'max' => 50,
            'ov' => [['cat' => ['k' => 'cat', 'id' => 12], 't' => ['*' => 'Bags'], 'hide' => true, 'badge' => 'New']],
            'cond' => null, 'hide' => ['a' => ['xs' => true]],
        ]]);
        $parser = F::parser();

        self::assertSame($stored, $parser->print($parser->parse($stored)));
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function faults(): array
    {
        return [
            'no category to read' => [['id' => 'g_1', 'k' => 'cats'], 'kids[0].root'],
            'a category read from an address' => [
                self::group(['root' => ['k' => 'url', 'u' => '/x']]),
                'kids[0].root.k',
            ],
            'three levels' => [self::group(['depth' => 3]), 'kids[0].depth'],
            'an order nobody registered' => [self::group(['sort' => 'random']), 'kids[0].sort'],
            'a way of showing nobody offers' => [self::group(['show' => 'carousel']), 'kids[0].show'],
            'a limit over 50' => [self::group(['max' => 51]), 'kids[0].max'],
            'an override that names no category' => [
                self::group(['ov' => [['t' => ['*' => 'Bags']]]]),
                'kids[0].ov[0].cat',
            ],
            'an override with a field it does not take' => [
                self::group(['ov' => [['cat' => ['k' => 'cat', 'id' => 12], 'colour' => 'red']]]),
                'kids[0].ov[0].colour',
            ],
            'overrides that are not a list' => [
                self::group(['ov' => ['cat' => ['k' => 'cat', 'id' => 12]]]),
                'kids[0].ov',
            ],
            'a field a group does not take' => [self::group(['sub' => 'drop']), 'kids[0].sub'],
        ];
    }

    /**
     * @param array<string,mixed> $group
     */
    #[DataProvider('faults')]
    public function testAGroupWithAFaultIsRefusedWithItsPlace(array $group, string $path): void
    {
        try {
            F::parser()->parse(F::menu([$group]));
            self::fail('The group was read.');
        } catch (InvalidTreeException $e) {
            self::assertSame($path, $e->getPath());
        }
    }

    public function testAGroupStandsAmongItemsOrInAColumnAndNotStraightInAPanel(): void
    {
        $stored = F::menu([F::item('i_a', ['sub' => 'mega', 'kids' => [self::group([])]])]);

        try {
            F::parser()->parse($stored);
            self::fail('The group was read.');
        } catch (InvalidTreeException $e) {
            self::assertSame('kids[0].kids[0]', $e->getPath());
        }
    }
}
