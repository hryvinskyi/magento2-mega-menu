<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\CategoryGroup;

/**
 * The orders a category group may put its categories in, by the value of its `sort` field
 *
 * Filled through the container configuration (argument `orders`); a module adds an order with an item of its own.
 */
class CategoryOrders
{
    /**
     * @var array<string, CategoryOrderInterface>
     */
    private array $orders = [];

    /**
     * @param array<array-key,CategoryOrderInterface> $orders each found by its own code
     */
    public function __construct(array $orders = [])
    {
        foreach ($orders as $order) {
            $this->orders[$order->getCode()] = $order;
        }
    }

    /**
     * Get every value of `sort` a group may have
     *
     * @return list<string>
     */
    public function codes(): array
    {
        return array_map('strval', array_keys($this->orders));
    }

    /**
     * Get every order, in the order they were registered
     *
     * @return list<CategoryOrderInterface>
     */
    public function all(): array
    {
        return array_values($this->orders);
    }

    /**
     * Get the order a value of `sort` names
     *
     * @param string $code
     * @return CategoryOrderInterface
     * @throws \InvalidArgumentException When no order answers for the value
     */
    public function get(string $code): CategoryOrderInterface
    {
        return $this->orders[$code]
            ?? throw new \InvalidArgumentException(sprintf('No order of categories is registered as "%s".', $code));
    }
}
