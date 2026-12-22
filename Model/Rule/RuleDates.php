<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Rule;

use Hryvinskyi\ExpressionTree\Api\Exception\InvalidExpressionException;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;

/**
 * The days on which the answer of a written menu's display rules can change: the change days of each of its rules
 *
 * A rule that does not read as one about a visit names no day: it hides its part every day.
 */
class RuleDates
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
     * The days a menu's rules name, each once, in calendar order
     *
     * @param WrittenHeadInterface $head
     * @return list<string> `Y-m-d`
     */
    public function of(WrittenHeadInterface $head): array
    {
        $expressions = [];
        foreach ($head->getRules() as $stored) {
            try {
                $expressions[] = $this->rules->read($stored);
            } catch (InvalidExpressionException) {
                continue;
            }
        }

        return $this->changeDays->of(...$expressions);
    }
}
