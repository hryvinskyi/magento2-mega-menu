<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Rule;

use Hryvinskyi\ExpressionTree\Api\Exception\InvalidExpressionException;
use Hryvinskyi\ExpressionTree\Api\ExpressionParserInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * Reads a display rule as an expression over the visit facts, and answers it in the expression's own stored form
 *
 * The refusal names the place of the fault inside the rule, below the rule's place in the menu's document.
 */
class RuleChecker implements RuleCheckerInterface
{
    /**
     * @param ExpressionParserInterface $expressions
     * @param RuleVocabulary $vocabulary
     */
    public function __construct(
        private readonly ExpressionParserInterface $expressions,
        private readonly RuleVocabulary $vocabulary
    ) {
    }

    /**
     * @inheritDoc
     */
    public function storedForm(array $rule, string $path): array
    {
        try {
            $expression = $this->expressions->parseDecoded($rule, $this->vocabulary);
        } catch (InvalidExpressionException $e) {
            $inner = $e->getPath();
            throw new InvalidTreeException(
                __('The display rule is not one about a visit.'),
                $inner === '' ? $path : $path . '.' . $inner,
                $e
            );
        }

        return $this->expressions->toArray($expression);
    }
}
