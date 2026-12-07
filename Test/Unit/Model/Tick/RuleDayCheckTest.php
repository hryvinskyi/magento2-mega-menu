<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Tick;

use Hryvinskyi\MegaMenu\Model\Cache\CachePurgerInterface;
use Hryvinskyi\MegaMenu\Model\Cache\MenuCacheTags;
use Hryvinskyi\MegaMenu\Model\Rule\RuleDateReached;
use Hryvinskyi\MegaMenu\Model\Tick\RuleDayCheck;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CachePurgerFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenStoreFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The day a display rule names: the menu's pages are purged on the first check that finds such a day after the last
 * check and not after the store's day today, a menu never checked counting as checked the day before; every check
 * records the day it was made on, once the purge is done
 */
class RuleDayCheckTest extends TestCase
{
    private const MENU = 7;

    /**
     * @return array<string, array{list<string>, string|null, string, bool}>
     */
    public static function days(): array
    {
        return [
            'a day after the last check and before today' => [['2026-12-01'], '2026-11-30', '2026-12-02', true],
            'a day that is today' => [['2026-12-01'], '2026-11-30', '2026-12-01', true],
            'a day that is tomorrow' => [['2026-12-02'], '2026-11-30', '2026-12-01', false],
            'a day that is the day of the last check' => [['2026-12-01'], '2026-12-01', '2026-12-02', false],
            'a menu never checked whose rules name today' => [['2026-12-02'], null, '2026-12-02', true],
            'a menu never checked whose rules do not name today' => [['2026-12-01'], null, '2026-12-02', false],
        ];
    }

    /**
     * @param list<string> $ruleDates
     */
    #[DataProvider('days')]
    public function testTheMenuIsPurgedOnlyWhenADayItsRulesNameWasReachedSinceTheLastCheck(
        array $ruleDates,
        ?string $lastChecked,
        string $today,
        bool $purged
    ): void {
        $store = new WrittenStoreFake();
        $store->save(
            (new WrittenFactoryFake())
                ->head(self::MENU, F::STORE, 'main-menu', 'rev', 'bar', 'subs', [], false, false, [], [], '', ''),
            '{}',
            $ruleDates,
            null,
            '2026-11-01 10:00:00'
        );
        $purger = new CachePurgerFake();

        (new RuleDayCheck($store, $purger, new MenuCacheTags(), new RuleDateReached()))->check(
            [[
                'menuId' => self::MENU,
                'storeId' => F::STORE,
                'switchDue' => false,
                'ruleDates' => $ruleDates,
                'checkedOn' => $lastChecked,
            ]],
            [F::STORE => $today]
        );

        self::assertSame(
            [$purged ? [['mgm_7', 'mgm_s_7']] : [], $today],
            [$purger->purges, $store->rows[self::MENU . ':' . F::STORE]['checkedOn']]
        );
    }

    public function testAPurgeThatFailsRecordsNoDaySoTheNextPassTriesAgain(): void
    {
        $store = new WrittenStoreFake();
        $store->save(
            (new WrittenFactoryFake())
                ->head(self::MENU, F::STORE, 'main-menu', 'rev', 'bar', 'subs', [], false, false, [], [], '', ''),
            '{}',
            ['2026-12-01'],
            null,
            '2026-11-01 10:00:00'
        );
        $store->markChecked(self::MENU, F::STORE, '2026-11-30');
        $purger = $this->createStub(CachePurgerInterface::class);
        $purger->method('purge')->willThrowException(new \RuntimeException('The cache went away.'));
        $thrown = null;

        try {
            (new RuleDayCheck($store, $purger, new MenuCacheTags(), new RuleDateReached()))->check(
                [[
                    'menuId' => self::MENU,
                    'storeId' => F::STORE,
                    'switchDue' => false,
                    'ruleDates' => ['2026-12-01'],
                    'checkedOn' => '2026-11-30',
                ]],
                [F::STORE => '2026-12-01']
            );
        } catch (\RuntimeException $failure) {
            $thrown = $failure->getMessage();
        }

        self::assertSame(
            ['The cache went away.', '2026-11-30'],
            [$thrown, $store->rows[self::MENU . ':' . F::STORE]['checkedOn']]
        );
    }
}
