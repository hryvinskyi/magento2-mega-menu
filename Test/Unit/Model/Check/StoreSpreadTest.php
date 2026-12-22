<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Check;

use Hryvinskyi\MegaMenu\Model\Check\StoreSpread;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A fault found in every store view checked is one finding for all of them; one found in some is a finding for each
 */
class StoreSpreadTest extends TestCase
{
    /**
     * @param list<int> $found
     * @param list<int> $checked
     * @param list<int|null> $expected
     */
    #[DataProvider('spreads')]
    public function testAFaultIsReportedForAllStoreViewsOrForEachOneItIsFoundIn(
        array $found,
        array $checked,
        array $expected
    ): void {
        self::assertSame($expected, (new StoreSpread())->of($found, $checked));
    }

    /**
     * @return array<string, array{list<int>, list<int>, list<int|null>}>
     */
    public static function spreads(): array
    {
        return [
            'found in every store view checked, in another order' => [[2, 1], [1, 2], [null]],
            'found in some of them' => [[3, 1], [1, 2, 3], [1, 3]],
            'found in none' => [[], [1, 2], []],
        ];
    }
}
