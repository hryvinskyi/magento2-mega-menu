<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\ExpressionTree\Api\FactsInterface;
use Hryvinskyi\MegaMenu\Model\Visit\FactsOfVisit;
use Hryvinskyi\MegaMenu\Model\Visit\Variant;
use Hryvinskyi\MegaMenu\Model\Visit\VisitFacts;
use Hryvinskyi\MegaMenu\Model\Visit\VisitValuesFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VariantInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;

/**
 * Builds the module's own variants and the facts of a visit, as the generated factories do in the shop
 */
class VisitValuesFake implements VisitValuesFactoryInterface
{
    public function __construct(private readonly VisitFacts $facts)
    {
    }

    public function variant(array $hiddenPartIds): VariantInterface
    {
        return (new Variant())->withHidden($hiddenPartIds);
    }

    public function facts(VisitInterface $visit): FactsInterface
    {
        return (new FactsOfVisit($this->facts))->withVisit($visit);
    }
}
