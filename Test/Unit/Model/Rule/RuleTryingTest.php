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
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidRuleException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A rule not yet saved, tried by the engine: whether it holds for a visit is what the storefront decides for that
 * visit, and the days on which its answer can change are the days its date conditions name
 *
 * Customer groups: 0 is a guest, 2 is Wholesale. Category 20 is Bags, 21 one of its subcategories. Visits fall on
 * 4 December 2026.
 */
class RuleTryingTest extends TestCase
{
    private const GUEST = 0;
    private const WHOLESALE = 2;

    /**
     * @return array<string, array{array<string, mixed>, \Closure(): VisitInterface, bool}>
     */
    public static function rulesAndVisits(): array
    {
        return [
            'a customer group the visit is in' => [
                V::rule(V::condition('customer_group', '()', '2,3')),
                static fn (): VisitInterface => V::visits()->forNoPage(F::STORE, self::WHOLESALE),
                true,
            ],
            'a first day after the day of the visit' => [
                V::rule(V::condition('date', '>=', '2026-12-05')),
                static fn (): VisitInterface => V::visits()->forNoPage(F::STORE, self::GUEST),
                false,
            ],
            'the type of the page visited' => [
                V::rule(V::condition('page_type', '==', 'category')),
                static fn (): VisitInterface => V::visits()->forPage(F::STORE, self::GUEST, 'category', 20, null),
                true,
            ],
            'a category whose subcategory is visited' => [
                V::rule(V::condition('category_page', '()', '20')),
                static fn (): VisitInterface => V::visits()->forPage(F::STORE, self::GUEST, 'category', 21, null),
                false,
            ],
            'the CMS page visited' => [
                V::rule(V::condition('cms_page', '()', 'contact')),
                static fn (): VisitInterface => V::visits()->forPage(F::STORE, self::GUEST, 'cms', null, 'contact'),
                true,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $rule
     * @param \Closure(): VisitInterface $visitOf
     */
    #[DataProvider('rulesAndVisits')]
    public function testARuleHoldsForAVisitExactlyWhenTheStorefrontShowsItsPartToThatVisit(
        array $rule,
        \Closure $visitOf,
        bool $holds
    ): void {
        $visit = $visitOf();
        $head = (new WrittenFactoryFake())->head(
            7,
            F::STORE,
            'main-menu',
            'r1',
            'b1',
            's1',
            ['b_ruled' => V::stored($rule)],
            false,
            false,
            [],
            [],
            '',
            ''
        );

        self::assertSame($holds, V::ruleTrying()->holds($rule, $visit));
        self::assertSame($holds ? [] : ['b_ruled'], V::failingRules()->partsOf($head, $visit));
    }

    public function testARuleThatDoesNotReadAsOneAboutAVisitIsRefusedWithThePlaceOfTheFault(): void
    {
        $rule = V::rule(V::condition('customer_group', '==', '0'), V::condition('weather', '==', 'rain'));

        try {
            V::ruleTrying()->holds($rule, V::visits()->forNoPage(F::STORE, self::GUEST));
            self::fail('A rule about a fact no module registers was tried.');
        } catch (InvalidRuleException $e) {
            self::assertSame('conditions[1].type', $e->getPath());
        }
    }

    public function testTheChangeDaysOfARuleThatDoesNotReadAsOneAboutAVisitAreRefused(): void
    {
        $this->expectException(InvalidRuleException::class);

        V::ruleTrying()->changeDays(V::rule(V::condition('date', '!=', '2026-12-24')));
    }

    public function testTheValuesARuleNamesForAFactAreThoseOfItsCompleteConditionsAboutThatFactEachOnce(): void
    {
        $rule = V::rule(
            V::condition('category_page', '()', '20,21'),
            V::condition('cms_page', '==', 'contact'),
            V::rule(V::condition('category_page', '!()', '21,30'), V::condition('category_page', '()', ''))
        );

        self::assertSame(['20', '21', '30'], V::ruleTrying()->valuesNamed($rule, 'category_page'));
    }

    public function testTheValuesOfARuleThatDoesNotReadAsOneAboutAVisitAreRefused(): void
    {
        $this->expectException(InvalidRuleException::class);

        V::ruleTrying()->valuesNamed(V::rule(V::condition('weather', '==', 'rain')), 'category_page');
    }

    /**
     * @return array<string, array{array<string, mixed>, list<string>}>
     */
    public static function datedRules(): array
    {
        $date = static fn (string $operator, string $value): array => V::rule(V::condition('date', $operator, $value));

        return [
            'on or after a day changes on that day' => [$date('>=', '2026-12-01'), ['2026-12-01']],
            'before a day changes on that day' => [$date('<', '2026-12-01'), ['2026-12-01']],
            'on or before a day changes on the day after' => [$date('<=', '2026-12-21'), ['2026-12-22']],
            'after the last day of a year changes on the first of the next' => [
                $date('>', '2026-12-31'),
                ['2027-01-01'],
            ],
            'on a day changes on that day and the day after' => [
                $date('==', '2026-12-24'),
                ['2026-12-24', '2026-12-25'],
            ],
            'a value that is no day of the calendar changes on no day' => [$date('>=', '2026-02-30'), []],
            'a rule without a date changes on no day' => [
                V::rule(V::condition('customer_group', '==', '2')),
                [],
            ],
            'the days of several date conditions come once each, in calendar order' => [
                V::rule(
                    V::condition('date', '<=', '2026-12-21'),
                    V::condition('customer_group', '==', '2'),
                    V::condition('date', '>=', '2026-12-01'),
                    V::condition('date', '<', '2026-12-22')
                ),
                ['2026-12-01', '2026-12-22'],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $rule
     * @param list<string> $days
     */
    #[DataProvider('datedRules')]
    public function testTheChangeDaysOfARuleAreTheDaysOnWhichItsAnswerCanChange(array $rule, array $days): void
    {
        self::assertSame($days, V::ruleTrying()->changeDays($rule));
    }
}
