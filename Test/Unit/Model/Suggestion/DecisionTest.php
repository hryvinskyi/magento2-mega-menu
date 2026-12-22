<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Suggestion\Decision;
use PHPUnit\Framework\TestCase;

class DecisionTest extends TestCase
{
    public function testShopRejectionsCompareWithTheAnsweredNumbersIncludingZeroAndTheDenominator(): void
    {
        $decision = new Decision();
        self::assertFalse($decision->changed(100, 0, 119, 0));
        self::assertTrue($decision->changed(100, 0, 120, 0));
        self::assertTrue($decision->changed(100, 0, 80, 0));
        self::assertTrue($decision->changed(0, 100, 1, 100));
        self::assertTrue($decision->changed(0, 100, 0, 120));
    }

    public function testModelAnswersStayHiddenAcrossNewWordingUntilTheReviewedTreeChanges(): void
    {
        $decision = new Decision();
        self::assertFalse($decision->returns(true, 'same', 'same', false, 0, 0, 0, 0));
        self::assertTrue($decision->returns(true, 'old', 'new', false, 0, 0, 0, 0));
        self::assertFalse($decision->returns(false, 'old', 'new', true, 10, 0, 20, 0));
    }
}
