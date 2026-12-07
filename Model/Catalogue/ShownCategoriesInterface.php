<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * The categories one store view shows, as that store view shows them
 */
interface ShownCategoriesInterface
{
    /**
     * A category as one store view shows it
     *
     * @param int $storeId
     * @param int $categoryId
     * @return CategoryFactInterface|null Null when it does not exist or is outside the store view's root category
     */
    public function get(int $storeId, int $categoryId): ?CategoryFactInterface;

    /**
     * The active categories below a category, $depth levels down, in the catalogue's order
     *
     * @param int $storeId
     * @param int $categoryId
     * @param int $depth
     * @return array<int, list<CategoryFactInterface>> Parent ID → its children
     */
    public function below(int $storeId, int $categoryId, int $depth): array;

    /**
     * The root category of a store view
     *
     * @param int $storeId
     * @return int
     */
    public function rootOf(int $storeId): int;
}
