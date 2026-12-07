<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Visit\Factory;

use Hryvinskyi\ExpressionTree\Api\FactsInterface;
use Hryvinskyi\MegaMenu\Model\Visit\FactsOfVisitFactory;
use Hryvinskyi\MegaMenu\Model\Visit\VariantFactory;
use Hryvinskyi\MegaMenu\Model\Visit\VisitValuesFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VariantInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;

/**
 * Delegates to the generated factories of the variant and of the facts of a visit
 *
 * Both are created empty and then filled: the hidden part ids are identifiers a person typed, and a generated factory
 * reads a nested `instance` or `argument` key of an array argument as wiring.
 */
class VisitValuesAdapter implements VisitValuesFactoryInterface
{
    /**
     * @param VariantFactory $variants
     * @param FactsOfVisitFactory $facts
     */
    public function __construct(
        private readonly VariantFactory $variants,
        private readonly FactsOfVisitFactory $facts
    ) {
    }

    /**
     * @inheritDoc
     */
    public function variant(array $hiddenPartIds): VariantInterface
    {
        return $this->variants->create()->withHidden($hiddenPartIds);
    }

    /**
     * @inheritDoc
     */
    public function facts(VisitInterface $visit): FactsInterface
    {
        return $this->facts->create()->withVisit($visit);
    }
}
