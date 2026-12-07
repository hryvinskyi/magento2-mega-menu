<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\CategoryGroup;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * One order a category group may put its categories in, for one value of its `sort` field
 *
 * Members fill the pool `CategoryOrders` (argument `orders`), each found by its own code.
 */
interface CategoryOrderInterface
{
    /**
     * Get the value of `sort` this order answers for
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * Get the order's name as an admin reads it, translated
     *
     * @return string
     */
    public function getLabel(): string;

    /**
     * The categories in this order; categories this order cannot tell apart keep the catalogue's order
     *
     * @param list<CategoryFactInterface> $categories in the catalogue's order
     * @param array<int,string> $titles category ID → the name the group shows it under
     * @param WriteContextInterface $context
     * @return list<CategoryFactInterface>
     */
    public function sort(array $categories, array $titles, WriteContextInterface $context): array;
}
