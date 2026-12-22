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
use PHPUnit\Framework\TestCase;

/**
 * The days on which the answer of a written menu's rules can change: each rule's change days, together
 *
 * Which day a date condition names is proven where a single rule is tried.
 */
class RuleDatesTest extends TestCase
{
    private static function date(string $operator, string $value): string
    {
        return V::stored(V::rule(V::condition('date', $operator, $value)));
    }

    /**
     * @param array<string, string> $rules
     * @return list<string>
     */
    private static function daysOf(array $rules): array
    {
        $head = (new WrittenFactoryFake())
            ->head(7, F::STORE, 'main-menu', 'r1', 'b1', 's1', $rules, false, false, [], [], '', '');

        return V::ruleDates()->of($head);
    }

    public function testTheDaysOfSeveralRulesComeOnceEachInCalendarOrder(): void
    {
        self::assertSame(
            ['2026-12-01', '2026-12-22'],
            self::daysOf([
                'b_1' => self::date('<=', '2026-12-21'),
                'b_2' => self::date('>=', '2026-12-01'),
                'b_3' => self::date('>=', '2026-12-01'),
            ])
        );
    }

    public function testARuleThatNoLongerReadsAsOneAboutAVisitNamesNoDayWhileTheOthersStillDo(): void
    {
        self::assertSame(
            ['2026-12-01'],
            self::daysOf([
                'b_gone' => V::stored(V::rule(V::condition('date', '!=', '2026-12-24'))),
                'b_1' => self::date('>=', '2026-12-01'),
            ])
        );
    }
}
