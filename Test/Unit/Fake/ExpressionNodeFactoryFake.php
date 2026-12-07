<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\ExpressionTree\Api\Data\Aggregator;
use Hryvinskyi\ExpressionTree\Api\Data\ConditionInterface;
use Hryvinskyi\ExpressionTree\Api\Data\ExpressionInterface;
use Hryvinskyi\ExpressionTree\Api\Data\GroupInterface;
use Hryvinskyi\ExpressionTree\Model\Condition;
use Hryvinskyi\ExpressionTree\Model\Expression;
use Hryvinskyi\ExpressionTree\Model\Group;
use Hryvinskyi\ExpressionTree\Model\NodeFactoryInterface;

/**
 * Builds the expression block's own nodes, as its generated factories do in the shop
 */
class ExpressionNodeFactoryFake implements NodeFactoryInterface
{
    public function expression(string $groupType, GroupInterface $root): ExpressionInterface
    {
        return new Expression($groupType, $root);
    }

    public function group(Aggregator $aggregator, array $children): GroupInterface
    {
        return new Group($aggregator, $children);
    }

    public function condition(
        string $field,
        ?string $attribute,
        string $operator,
        string $storedValue,
        ?bool $valueProcessed,
        bool $valueIsList
    ): ConditionInterface {
        return new Condition($field, $attribute, $operator, $storedValue, $valueProcessed, $valueIsList);
    }
}
