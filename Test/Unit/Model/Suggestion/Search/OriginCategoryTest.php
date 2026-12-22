<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion\Search;

use Hryvinskyi\MegaMenu\Model\Suggestion\Search\OriginCategory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OriginCategoryTest extends TestCase
{
    /** @return array<string,array{list<list<int>>,int}> */
    public static function places(): array
    {
        return [
            'a category page, or a product in one category' => [[[10, 11]], 11],
            'a product in two categories of one branch' => [[[10, 11, 14], [10, 11, 15]], 11],
            'a product listed in a branch and under it' => [[[10, 11], [10]], 10],
            'a product of two branches' => [[[10, 11], [20, 11]], 0],
            'any other page' => [[], 0],
        ];
    }

    /** @param list<list<int>> $paths */
    #[DataProvider('places')]
    public function testASearchBelongsToTheDeepestCategoryThatEveryPlaceOfThePageShares(array $paths, int $origin): void
    {
        self::assertSame($origin, (new OriginCategory())->of($paths));
    }
}
