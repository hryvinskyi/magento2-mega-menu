<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\CategoryAvailability\Api\CategoryAvailabilityInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\ShownCategoriesInterface;

/**
 * What the write under way has read of the shop, and the categories its bar links to
 *
 * A write reads the active categories of a store view and their availability once, when a part first asks, and
 * answers every later question from what it read: the category groups, the tabs, the items and the blocks of one
 * write all see the same catalogue, and a page of the catalogue is never read twice. start() forgets what an
 * earlier write read, so the figures of one write never reach the next.
 */
class WriteSession
{
    /**
     * How many levels below the root are read: all of them
     */
    private const EVERY_LEVEL = 100;

    /**
     * @var list<int>
     */
    private array $barCategoryIds = [];

    /**
     * @var array<int, array<int, list<CategoryFactInterface>>> store view → parent ID → its active children
     */
    private array $children = [];

    /**
     * @var array<int, array<int, CategoryFactInterface>> store view → category ID → the active category
     */
    private array $categoriesById = [];

    /**
     * @var array<int, array<int, AvailabilityInterface>> store view → category ID → availability
     */
    private array $availability = [];

    /**
     * @param ShownCategoriesInterface $categories
     * @param CategoryAvailabilityInterface $figures
     */
    public function __construct(
        private readonly ShownCategoriesInterface $categories,
        private readonly CategoryAvailabilityInterface $figures
    ) {
    }

    /**
     * Start a write: forget what an earlier one read
     *
     * @param list<int> $barCategoryIds the categories an item at the top level links to
     * @return void
     */
    public function start(array $barCategoryIds): void
    {
        $this->barCategoryIds = $barCategoryIds;
        $this->children = [];
        $this->categoriesById = [];
        $this->availability = [];
    }

    /**
     * Start a catalogue read with counts for switched-off categories in the same batch as the active tree
     *
     * @param int $storeId
     * @param list<int> $categoryIds
     * @return void
     */
    public function startCatalogue(int $storeId, array $categoryIds): void
    {
        $this->start([]);
        $this->read($storeId, $categoryIds);
    }

    /**
     * The categories an item at the top level of the menu being written links to
     *
     * @return list<int>
     */
    public function barCategoryIds(): array
    {
        return $this->barCategoryIds;
    }

    /**
     * The active categories right below a category, in the catalogue's order
     *
     * @param int $storeId
     * @param int $categoryId
     * @return list<CategoryFactInterface>
     */
    public function childrenOf(int $storeId, int $categoryId): array
    {
        return $this->read($storeId)[$categoryId] ?? [];
    }

    /**
     * An active category below the store view's root category
     *
     * @param int $storeId
     * @param int $categoryId
     * @return CategoryFactInterface|null Null for the root category itself and for a category that is not active
     *         below it
     */
    public function category(int $storeId, int $categoryId): ?CategoryFactInterface
    {
        $this->read($storeId);

        return $this->categoriesById[$storeId][$categoryId] ?? null;
    }

    /**
     * What a category lists and has in stock
     *
     * @param int $storeId
     * @param int $categoryId
     * @return AvailabilityInterface
     */
    public function availabilityOf(int $storeId, int $categoryId): AvailabilityInterface
    {
        $this->read($storeId);

        return $this->availability[$storeId][$categoryId]
            ??= $this->figures->forCategory($storeId, $categoryId);
    }

    /**
     * The active categories of a store view, read with their availability the first time a write asks
     *
     * @param int $storeId
     * @param list<int> $extraIds categories whose counts are needed even outside the active tree
     * @return array<int, list<CategoryFactInterface>> parent ID → its active children
     */
    private function read(int $storeId, array $extraIds = []): array
    {
        if (isset($this->children[$storeId])) {
            return $this->children[$storeId];
        }
        $root = $this->categories->rootOf($storeId);
        $children = $this->categories->below($storeId, $root, self::EVERY_LEVEL);
        $ids = array_fill_keys($extraIds, true);
        $ids[$root] = true;
        $this->categoriesById[$storeId] = [];
        foreach ($children as $level) {
            foreach ($level as $category) {
                $ids[$category->getId()] = true;
                $this->categoriesById[$storeId][$category->getId()] = $category;
            }
        }
        $this->children[$storeId] = $children;
        $this->availability[$storeId] = $this->figures->forCategories($storeId, array_keys($ids));

        return $children;
    }
}
