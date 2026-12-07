<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\CategoryAvailability\Api\CategoryAvailabilityInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityInterface;
use Hryvinskyi\CategoryAvailability\Model\Data\Availability;

/**
 * Availability held in memory, the same in every store view; a category never counted has nothing listed
 */
class CategoryAvailabilityFake implements CategoryAvailabilityInterface
{
    /**
     * @var array<int, AvailabilityInterface>
     */
    private array $figures = [];

    /**
     * Set what a category lists and has in stock
     *
     * @param int $categoryId
     * @param int $listed
     * @param int $inStock
     * @param bool $branchHasStock whether the category or one below it has a product in stock
     * @return void
     */
    public function set(int $categoryId, int $listed, int $inStock, bool $branchHasStock): void
    {
        $this->figures[$categoryId] = new Availability($listed, $inStock, $branchHasStock);
    }

    public function forCategory(int $storeId, int $categoryId): AvailabilityInterface
    {
        return $this->figures[$categoryId] ?? new Availability(0, 0, false);
    }

    public function forCategories(int $storeId, array $categoryIds): array
    {
        $figures = [];
        foreach ($categoryIds as $categoryId) {
            $figures[$categoryId] = $this->forCategory($storeId, $categoryId);
        }

        return $figures;
    }
}
