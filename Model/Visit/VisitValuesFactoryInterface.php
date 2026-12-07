<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Visit;

use Hryvinskyi\ExpressionTree\Api\FactsInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VariantInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;

/**
 * Creates what display rules work with besides the visit itself; each method creates one object from its arguments
 */
interface VisitValuesFactoryInterface
{
    /**
     * Create the variant that hides these parts
     *
     * @param list<string> $hiddenPartIds
     * @return VariantInterface
     */
    public function variant(array $hiddenPartIds): VariantInterface;

    /**
     * Create what a visit answers to a display rule
     *
     * @param VisitInterface $visit
     * @return FactsInterface
     */
    public function facts(VisitInterface $visit): FactsInterface;
}
