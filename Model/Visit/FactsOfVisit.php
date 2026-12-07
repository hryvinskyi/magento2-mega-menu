<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Visit;

use Hryvinskyi\ExpressionTree\Api\FactsInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;

/**
 * What one visit answers to a display rule: each condition's field is a visit fact, asked about this visit
 *
 * A field no fact is registered for is not given, so a condition about it is passed over. A new instance is of no
 * visit; withVisit() answers a copy for one.
 */
class FactsOfVisit implements FactsInterface
{
    /**
     * @var VisitInterface|null
     */
    private ?VisitInterface $visit = null;

    /**
     * @param VisitFacts $facts
     */
    public function __construct(private readonly VisitFacts $facts)
    {
    }

    /**
     * A copy answering for a visit
     *
     * @param VisitInterface $visit
     * @return self
     */
    public function withVisit(VisitInterface $visit): self
    {
        $copy = clone $this;
        $copy->visit = $visit;

        return $copy;
    }

    /**
     * @inheritDoc
     * @throws \LogicException When asked before a visit was given
     */
    public function valuesOf(string $field, ?string $attribute): ?array
    {
        $visit = $this->visit ?? throw new \LogicException('The facts of a visit are asked before a visit is given.');

        return $this->facts->has($field) ? $this->facts->get($field)->valuesFor($visit) : null;
    }
}
