<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\Head;

use Hryvinskyi\ExpressionTree\Api\Exception\InvalidExpressionException;
use Hryvinskyi\ExpressionTree\Api\ExpressionParserInterface;
use Hryvinskyi\MegaMenu\Model\Rule\RuleVocabulary;
use Hryvinskyi\MegaMenu\Model\Visit\VisitFacts;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;

/**
 * The display rules of a written menu, and whether one of them asks about the page being viewed
 *
 * A rule is the field `cond` of an item, a category group or a block; a rule with nothing to ask always holds, so
 * it is not kept.
 */
class PartRules
{
    private const RULE = 'cond';

    /**
     * @param ExpressionParserInterface $expressions
     * @param RuleVocabulary $vocabulary
     * @param VisitFacts $facts
     */
    public function __construct(
        private readonly ExpressionParserInterface $expressions,
        private readonly RuleVocabulary $vocabulary,
        private readonly VisitFacts $facts
    ) {
    }

    /**
     * The stored text of the rule of each part that has one, among the parts written
     *
     * @param TreeInterface $tree
     * @param list<string> $partIds the parts something was written from
     * @return array<string, string> part ID → the stored text of its rule
     * @throws InvalidExpressionException When a rule the tree holds is not one about a visit
     */
    public function of(TreeInterface $tree, array $partIds): array
    {
        $rules = [];
        foreach ($partIds as $partId) {
            $rule = $tree->find($partId)?->getValues()->toArray()[self::RULE] ?? null;
            if (!is_array($rule)) {
                continue;
            }
            $expression = $this->expressions->parseDecoded($rule, $this->vocabulary);
            if (!$expression->isEmpty()) {
                $rules[$partId] = $this->expressions->print($expression);
            }
        }

        return $rules;
    }

    /**
     * Whether a rule asks about a fact of the page being viewed
     *
     * @param array<string,string> $rules part ID → the stored text of its rule
     * @return bool
     * @throws InvalidExpressionException When a rule is not one about a visit
     */
    public function asksAboutPage(array $rules): bool
    {
        foreach ($rules as $rule) {
            foreach ($this->expressions->parse($rule, $this->vocabulary)->getConditions() as $condition) {
                $field = $condition->getField();
                if ($this->facts->has($field) && $this->facts->get($field)->isAboutPage()) {
                    return true;
                }
            }
        }

        return false;
    }
}
