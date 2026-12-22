<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Visit;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\VisitFixture as V;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;
use Hryvinskyi\MegaMenuApi\Api\VisitFactoryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The day of a visit asked for a day is that day, whatever day it is in the store's calendar
 *
 * A visit asked for no day is of the store's today, which the dated display rules prove.
 */
class VisitDayTest extends TestCase
{
    private const GUEST = 0;
    private const CHOSEN_DAY = '2027-03-15';

    /**
     * @return array<string, array{\Closure(VisitFactoryInterface): VisitInterface, string}>
     */
    public static function visits(): array
    {
        return [
            'a visit of a page, asked for a day' => [
                static fn (VisitFactoryInterface $visits): VisitInterface
                    => $visits->forPage(F::STORE, self::GUEST, 'category', 20, null, self::CHOSEN_DAY),
                self::CHOSEN_DAY,
            ],
            'a visit of no particular page, asked for a day' => [
                static fn (VisitFactoryInterface $visits): VisitInterface
                    => $visits->forNoPage(F::STORE, self::GUEST, self::CHOSEN_DAY),
                self::CHOSEN_DAY,
            ],
        ];
    }

    /**
     * @param \Closure(VisitFactoryInterface): VisitInterface $asked
     */
    #[DataProvider('visits')]
    public function testAVisitAskedForADayIsOfThatDay(\Closure $asked, string $day): void
    {
        $visits = V::visits();

        self::assertSame($day, $asked($visits)->getDate());
    }
}
