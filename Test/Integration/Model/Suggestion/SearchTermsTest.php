<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Suggestion\Search\SearchTermsInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * Searches counted in the real table
 */
#[DbIsolation(true)]
class SearchTermsTest extends TestCase
{
    public function testAWindowCountsEachTermByItsLettersAndByWhereItsSearchesBegan(): void
    {
        $terms = Objects::get(SearchTermsInterface::class);
        $searches = [
            ['2036-03-01', 'resume', 0], ['2036-03-02', 'resume', 0], ['2036-03-31', 'resume', 7],
            ['2036-03-31', 'resume', 7], ['2036-03-15', 'résumé', 0], ['2036-04-01', 'resume', 7],
        ];
        foreach ($searches as [$day, $term, $category]) {
            if (!$terms->add(1, $day, $term, $category)) {
                $terms->start(1, $day, $term, $category);
            }
        }
        self::assertSame(1, $terms->rowsOn(1, '2036-03-31'));
        self::assertSame(['terms' => 2, 'searches' => 4], $terms->totals(1, '2036-03-02', '2036-03-31'));
        self::assertSame(
            [['term' => 'resume', 'searches' => 3, 'origins' => [0 => 1, 7 => 2]]],
            $terms->frequent(1, '2036-03-02', '2036-03-31', 2)
        );
        $terms->removeBefore(1, '2036-03-31');
        self::assertSame(['terms' => 1, 'searches' => 3], $terms->totals(1, '2036-01-01', '2036-12-31'));
    }
}
