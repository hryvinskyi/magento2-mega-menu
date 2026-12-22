<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Rule;

use Hryvinskyi\ExpressionTree\Api\Data\ConditionInterface;
use Hryvinskyi\ExpressionTree\Api\Data\ExpressionInterface;
use Hryvinskyi\MegaMenu\Model\Visit\Fact\DateFact;

/**
 * The days on which the answer of a display rule can change
 *
 * Such a day is the first one on which a date condition answers differently from the day before. For a condition on
 * day D, "on or after" and "before" change on D; "on or before" and "after" change on the day after D; "is" changes
 * on both. An operator this lookup does not hold is taken to change on both, which can only ask for a needless
 * check, never miss one. A value that is no day of the calendar names no day.
 */
class RuleChangeDays
{
    /**
     * Operator code → the days after D on which its answer changes
     */
    private const CHANGES = [
        '>=' => [0],
        '<' => [0],
        '<=' => [1],
        '>' => [1],
        '==' => [0, 1],
    ];

    private const UNKNOWN_OPERATOR = [0, 1];

    /**
     * The days the rules' date conditions name, each once, in calendar order
     *
     * @param ExpressionInterface ...$rules
     * @return list<string> `Y-m-d`
     */
    public function of(ExpressionInterface ...$rules): array
    {
        $days = [];
        foreach ($rules as $rule) {
            foreach ($rule->getConditions() as $condition) {
                if ($condition->getField() === DateFact::CODE) {
                    $days = [...$days, ...$this->daysOf($condition)];
                }
            }
        }
        $days = array_values(array_unique($days));
        sort($days, SORT_STRING);

        return $days;
    }

    /**
     * The days on which a date condition's answer changes
     *
     * @param ConditionInterface $condition
     * @return list<string> `Y-m-d`
     */
    private function daysOf(ConditionInterface $condition): array
    {
        $days = [];
        foreach ($condition->getValues() as $value) {
            foreach (self::CHANGES[$condition->getOperator()] ?? self::UNKNOWN_OPERATOR as $offset) {
                $day = $this->dayAfter($value, $offset);
                if ($day !== null) {
                    $days[] = $day;
                }
            }
        }

        return $days;
    }

    /**
     * The day that many days after a day of the calendar
     *
     * @param string $day `Y-m-d`
     * @param int $count
     * @return string|null `Y-m-d`; null when the text is no day of the calendar
     */
    private function dayAfter(string $day, int $count): ?string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $day, $parts) !== 1
            || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])
        ) {
            return null;
        }

        $midnight = gmmktime(0, 0, 0, (int)$parts[2], (int)$parts[3] + $count, (int)$parts[1]);

        return $midnight === false ? null : gmdate('Y-m-d', $midnight);
    }
}
