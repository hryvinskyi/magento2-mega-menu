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
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidRuleException;
use Hryvinskyi\MegaMenuApi\Api\Rule\RuleTryingInterface;

/**
 * Tries a display rule with the reading and the evaluation the storefront uses
 *
 * Where the storefront hides the part of a rule that does not read, this refuses the rule with the place of the
 * fault, so the editor can report it.
 */
class RuleTrying implements RuleTryingInterface
{
    /**
     * @param VisitRules $rules
     * @param RuleChangeDays $changeDays
     */
    public function __construct(
        private readonly VisitRules $rules,
        private readonly RuleChangeDays $changeDays
    ) {
    }

    /**
     * @inheritDoc
     */
    public function holds(array $rule, VisitInterface $visit): bool
    {
        return $this->rules->holds($this->read($rule), $this->rules->answersOf($visit));
    }

    /**
     * @inheritDoc
     */
    public function changeDays(array $rule): array
    {
        return $this->changeDays->of($this->read($rule));
    }

    /**
     * @inheritDoc
     */
    public function valuesNamed(array $rule, string $fact): array
    {
        $named = [];
        foreach ($this->read($rule)->getConditions() as $condition) {
            if ($condition->getField() !== $fact) {
                continue;
            }
            foreach ($condition->getValues() as $value) {
                $named[$value] = $value;
            }
        }

        return array_values($named);
    }

    /**
     * The expression a rule holds
     *
     * @param array<array-key,mixed> $rule
     * @return ExpressionInterface
     * @throws InvalidRuleException When the rule does not read as one about a visit
     */
    private function read(array $rule): ExpressionInterface
    {
        try {
            return $this->rules->readDecoded($rule);
        } catch (InvalidExpressionException $e) {
            throw new InvalidRuleException(
                __('The display rule is not one about a visit: %1', $e->getMessage()),
                $e->getPath(),
                $e
            );
        }
    }
}
