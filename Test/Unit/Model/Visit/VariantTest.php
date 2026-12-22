<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Visit;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\VisitValuesFake;
use PHPUnit\Framework\TestCase;

/**
 * The parts a variant hides, as it lists them: once each, in one order whatever order they were found in, so two
 * variants hiding the same parts list them alike — and each as the identifier it is, digits and all
 */
class VariantTest extends TestCase
{
    public function testAVariantListsEachPartItHidesOnceInTheOrderOfTheirIdentifiers(): void
    {
        $variants = new VisitValuesFake(TreeFixture::visitFacts());

        $hidden = $variants->variant(['i_trade', '10', 'i_bags', '9', 'i_trade'])->getHidden();

        self::assertSame(['10', '9', 'i_bags', 'i_trade'], $hidden);
    }
}
