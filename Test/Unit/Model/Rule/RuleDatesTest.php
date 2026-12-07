<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Rule;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\VisitFixture as V;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The days on which the answer of a menu's rules can change: the first day a date condition answers differently
 * from the day before
 */
class RuleDatesTest extends TestCase
{
    private static function date(string $operator, string $value): string
    {
        return V::stored(V::rule(V::condition('date', $operator, $value)));
    }

    /**
     * @return array<string, array{array<string, string>, list<string>}>
     */
    public static function rules(): array
    {
        return [
            'on or after a day names that day' => [['b_1' => self::date('>=', '2026-12-01')], ['2026-12-01']],
            'before a day names that day' => [['b_1' => self::date('<', '2026-12-01')], ['2026-12-01']],
            'on or before a day names the day after' => [['b_1' => self::date('<=', '2026-12-21')], ['2026-12-22']],
            'after the last day of a year names the first of the next' => [
                ['b_1' => self::date('>', '2026-12-31')],
                ['2027-01-01'],
            ],
            'on a day names that day and the day after' => [
                ['b_1' => self::date('==', '2026-12-24')],
                ['2026-12-24', '2026-12-25'],
            ],
            'a rule without a date names none' => [
                ['i_a' => V::stored(V::rule(V::condition('customer_group', '==', '2')))],
                [],
            ],
            'a date condition whose value is no day of the calendar names none' => [
                ['b_1' => self::date('>=', '2026-02-30')],
                [],
            ],
            'the days of several rules come once each, in calendar order' => [
                [
                    'b_1' => self::date('<=', '2026-12-21'),
                    'b_2' => self::date('>=', '2026-12-01'),
                    'b_3' => self::date('>=', '2026-12-01'),
                ],
                ['2026-12-01', '2026-12-22'],
            ],
        ];
    }

    /**
     * @param array<string, string> $rules
     * @param list<string> $days
     */
    #[DataProvider('rules')]
    public function testTheDaysARuleNamesAreTheDaysItsAnswerCanChange(array $rules, array $days): void
    {
        $head = (new WrittenFactoryFake())
            ->head(7, F::STORE, 'main-menu', 'r1', 'b1', 's1', $rules, false, false, [], [], '', '');

        self::assertSame($days, V::ruleDates()->of($head));
    }
}
