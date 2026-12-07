<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Visit;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\BlockKindFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\VisitFixture as V;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which parts of a written menu a visit is shown: a part whose display rule fails is left out
 *
 * Customer groups: 0 is a guest, 2 is Wholesale, 3 is Retailer. Category 20 is Bags, 21 one of its subcategories.
 */
class DisplayRulesTest extends TestCase
{
    private const GUEST = 0;
    private const WHOLESALE = 2;

    private function shop(): F
    {
        return (new F())->block(new BlockKindFake(
            'note',
            ['cond'],
            [],
            static fn (PartInterface $part): WrittenBlockInterface
                => (new WrittenFactoryFake())->block($part->getId(), $part->getId(), 'note', 'A note')
        ));
    }

    /**
     * An item that links nowhere, titled with its identifier, with a display rule when one is given
     *
     * @param array<string, mixed>|null $rule
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    private static function item(string $id, ?array $rule = null, array $fields = []): array
    {
        return ['id' => $id, 'k' => 'item', 't' => ['*' => $id], 'link' => ['k' => 'none']]
            + ($rule === null ? [] : ['cond' => $rule])
            + $fields;
    }

    public function testAnItemForWholesaleAndRetailersIsLeftOutForAGuestAndShownToWholesale(): void
    {
        $menu = $this->shop()->write([
            self::item('i_trade', V::rule(V::condition('customer_group', '()', '2,3'))),
            self::item('i_all'),
        ]);

        self::assertSame(['i_all'], V::shown($menu, V::visits()->forNoPage(F::STORE, self::GUEST)));
        self::assertSame(['i_trade', 'i_all'], V::shown($menu, V::visits()->forNoPage(F::STORE, self::WHOLESALE)));
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function days(): array
    {
        return [
            'the day before the first' => ['2026-11-30 12:00:00', 'UTC', false],
            'the first day of the store\'s calendar, while UTC is still on the day before' => [
                '2026-12-01 00:30:00',
                'Europe/Kyiv',
                true,
            ],
            'the last day' => ['2026-12-21 12:00:00', 'UTC', true],
            'the day after the last' => ['2026-12-22 12:00:00', 'UTC', false],
        ];
    }

    #[DataProvider('days')]
    public function testABlockOnBetweenTwoDatesIsShownOnThoseDaysOfTheStoresCalendarOnly(
        string $instant,
        string $timezone,
        bool $shown
    ): void {
        $menu = $this->shop()->write([
            self::item('i_sale', null, ['sub' => 'mega', 'kids' => [
                ['id' => 'c_1', 'k' => 'col', 'w' => 12, 'kids' => [
                    ['id' => 'b_sale', 'k' => 'note', 'cond' => V::rule(
                        V::condition('date', '>=', '2026-12-01'),
                        V::condition('date', '<=', '2026-12-21')
                    )],
                    ['id' => 'b_all', 'k' => 'note'],
                ]],
            ]]),
        ]);
        $visit = V::visits(new \DateTimeImmutable($instant, new \DateTimeZone($timezone)))
            ->forNoPage(F::STORE, self::GUEST);

        self::assertSame(
            $shown ? ['i_sale', 'c_1', 'b_sale', 'b_all'] : ['i_sale', 'c_1', 'b_all'],
            V::shown($menu, $visit)
        );
    }

    /**
     * @return array<string, array{string, int|null, string|null, list<string>}>
     */
    public static function pages(): array
    {
        return [
            'the page of Bags' => ['category', 20, null, ['i_type', 'i_bags', 'i_all']],
            'the page of a subcategory of Bags' => ['category', 21, null, ['i_type', 'i_all']],
            'the Contact page' => ['cms', null, 'contact', ['i_contact', 'i_all']],
            'the home page, a CMS page of another identifier' => ['home', null, 'home', ['i_all']],
        ];
    }

    /**
     * @param list<string> $shown
     */
    #[DataProvider('pages')]
    public function testRulesAboutThePageHoldOnThePagesTheyName(
        string $pageType,
        ?int $categoryId,
        ?string $cmsPage,
        array $shown
    ): void {
        $menu = $this->shop()->write([
            self::item('i_type', V::rule(V::condition('page_type', '==', 'category'))),
            self::item('i_bags', V::rule(V::condition('category_page', '()', '20'))),
            self::item('i_contact', V::rule(V::condition('cms_page', '()', 'contact'))),
            self::item('i_all'),
        ]);
        $visit = V::visits()->forPage(F::STORE, self::GUEST, $pageType, $categoryId, $cmsPage);

        self::assertSame($shown, V::shown($menu, $visit));
    }

    public function testForNoParticularPageARuleAboutThePageIsPassedOverWhileTheCustomerGroupStillDecides(): void
    {
        $menu = $this->shop()->write([
            self::item('i_page', V::rule(V::condition('page_type', '==', 'category'))),
            self::item('i_trade', V::rule(V::condition('customer_group', '()', '2'))),
        ]);

        self::assertSame(['i_page'], V::shown($menu, V::visits()->forNoPage(F::STORE, self::GUEST)));
    }

    public function testTheEntriesOfACategoryGroupAreLeftOutWithTheGroupWhenItsRuleFails(): void
    {
        $menu = $this->shop()
            ->category(10, F::ROOT, 'Women')->stocked(10)
            ->category(11, F::ROOT, 'Men')->stocked(11)
            ->write([
                ['id' => 'g_1', 'k' => 'cats', 'root' => ['k' => 'root'],
                    'cond' => V::rule(V::condition('customer_group', '()', '2'))],
                self::item('i_all'),
            ]);

        self::assertSame(['i_all'], V::shown($menu, V::visits()->forNoPage(F::STORE, self::GUEST)));
        self::assertSame(
            ['g_1:10', 'g_1:11', 'i_all'],
            V::shown($menu, V::visits()->forNoPage(F::STORE, self::WHOLESALE))
        );
    }

    public function testARuleThatNoLongerReadsAsOneAboutAVisitHidesItsPartAndIsLoggedOnce(): void
    {
        $head = (new WrittenFactoryFake())->head(
            7,
            F::STORE,
            'main-menu',
            'r1',
            'b1',
            's1',
            [
                'i_gone' => V::stored(V::rule(V::condition('weather', '==', 'rain'))),
                'i_kept' => V::stored(V::rule(V::condition('customer_group', '==', '0'))),
            ],
            false,
            false,
            [],
            [],
            '',
            ''
        );
        $log = new LoggerFake();
        $menus = V::menuForVisit($log);
        $visit = V::visits()->forNoPage(F::STORE, self::GUEST);

        $menus->variantOf($head, $visit);
        $variant = $menus->variantOf($head, $visit);

        self::assertTrue($variant->hides('i_gone'));
        self::assertFalse($variant->hides('i_kept'));
        self::assertCount(1, $log->entries);
        self::assertSame('i_gone', $log->entries[0]['context']['part'] ?? null);
    }

    public function testGroupsShownTheSamePartsShareAVariantAndAGroupShownOtherPartsHasAnother(): void
    {
        $head = $this->shop()->write([
            self::item('i_trade', V::rule(V::condition('customer_group', '()', '2,3'))),
            self::item('i_staff', V::rule(V::condition('customer_group', '!=', '4'))),
        ])->getHead();
        $key = static fn (int $group): string
            => V::menuForVisit()->variantOf($head, V::visits()->forNoPage(F::STORE, $group))->getKey();

        self::assertSame($key(0), $key(1));
        self::assertNotSame('', $key(0));
        self::assertNotSame($key(0), $key(4));
        self::assertSame('', $key(self::WHOLESALE));
    }
}
