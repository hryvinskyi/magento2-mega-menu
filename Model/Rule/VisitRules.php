<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Rule;

use Hryvinskyi\ExpressionTree\Api\Data\ExpressionInterface;
use Hryvinskyi\ExpressionTree\Api\Exception\InvalidExpressionException;
use Hryvinskyi\ExpressionTree\Api\ExpressionEvaluatorInterface;
use Hryvinskyi\ExpressionTree\Api\ExpressionParserInterface;
use Hryvinskyi\ExpressionTree\Api\FactsInterface;
use Hryvinskyi\MegaMenu\Model\Visit\VisitValuesFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;

/**
 * Display rules as expressions over the visit facts: the one reading and the one answer every caller shares
 *
 * The storefront, which hides the parts whose rule fails, and the editor, which tries a rule not yet saved, both read
 * a rule and answer it here, so the two cannot disagree about a visit.
 */
class VisitRules
{
    /**
     * @param ExpressionParserInterface $expressions
     * @param RuleVocabulary $vocabulary
     * @param ExpressionEvaluatorInterface $evaluator
     * @param VisitValuesFactoryInterface $values
     */
    public function __construct(
        private readonly ExpressionParserInterface $expressions,
        private readonly RuleVocabulary $vocabulary,
        private readonly ExpressionEvaluatorInterface $evaluator,
        private readonly VisitValuesFactoryInterface $values
    ) {
    }

    /**
     * The expression a rule's stored text holds
     *
     * @param string $stored
     * @return ExpressionInterface
     * @throws InvalidExpressionException When the text does not read as a rule about a visit
     */
    public function read(string $stored): ExpressionInterface
    {
        return $this->expressions->parse($stored, $this->vocabulary);
    }

    /**
     * The expression a rule holds, given in its stored form already decoded
     *
     * @param array<array-key,mixed> $rule
     * @return ExpressionInterface
     * @throws InvalidExpressionException When the rule does not read as one about a visit
     */
    public function readDecoded(array $rule): ExpressionInterface
    {
        return $this->expressions->parseDecoded($rule, $this->vocabulary);
    }

    /**
     * What a visit answers to display rules
     *
     * @param VisitInterface $visit
     * @return FactsInterface
     */
    public function answersOf(VisitInterface $visit): FactsInterface
    {
        return $this->values->facts($visit);
    }

    /**
     * Whether a rule holds for what a visit answers
     *
     * @param ExpressionInterface $rule
     * @param FactsInterface $answers
     * @return bool
     */
    public function holds(ExpressionInterface $rule, FactsInterface $answers): bool
    {
        return $this->evaluator->holds($rule, $answers);
    }
}
