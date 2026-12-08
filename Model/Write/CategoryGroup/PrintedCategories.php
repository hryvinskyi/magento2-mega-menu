<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\CategoryGroup;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * The categories a group prints out of those it does not leave out: put in the group's own order, then cut to the
 * number it shows at most
 *
 * The order and the limit decide together which categories are printed at all, so a screen that says what a group
 * prints and the write that prints it read them here rather than each working them out.
 */
class PrintedCategories
{
    private const DEFAULT_ORDER = 'pos';
    private const NO_LIMIT = 0;

    /**
     * @param CategoryOrders $orders
     */
    public function __construct(private readonly CategoryOrders $orders)
    {
    }

    /**
     * The categories a group prints, in the order it prints them
     *
     * @param ValuesInterface $group the group's fields
     * @param list<CategoryFactInterface> $considered the categories it does not leave out
     * @param array<int,string> $titles the title each of them is shown under, by category
     * @param WriteContextInterface $context
     * @return list<CategoryFactInterface>
     */
    public function of(
        ValuesInterface $group,
        array $considered,
        array $titles,
        WriteContextInterface $context
    ): array {
        $sorted = $this->orders->get($group->text('sort', self::DEFAULT_ORDER))->sort($considered, $titles, $context);
        $limit = $group->number('max');

        return $limit > self::NO_LIMIT ? array_slice($sorted, 0, $limit) : $sorted;
    }
}
