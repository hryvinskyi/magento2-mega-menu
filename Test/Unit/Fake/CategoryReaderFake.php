<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Catalogue\CatalogueCategoriesInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryPathsInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\SearchedCategoriesInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\ShownCategoriesInterface;

/**
 * A catalogue held in memory: the same categories in every store view, one root; below() lists the active ones
 *
 * A search matches an active category whose name holds the words, whatever their case, and answers them by name.
 * Every category, active or not, is listed in the order a test gives them.
 */
class CategoryReaderFake implements
    ShownCategoriesInterface,
    CategoryPathsInterface,
    SearchedCategoriesInterface,
    CatalogueCategoriesInterface
{
    /**
     * The IDs of the categories whose name the store view sets itself
     *
     * @var list<int>
     */
    public array $ownNamed = [];

    /**
     * Every path a category was looked up by, in the order it was asked
     *
     * @var list<string>
     */
    public array $pathsAsked = [];

    /**
     * Every search the catalogue was asked, as `<words>/<storeId>/<limit>`
     *
     * @var list<string>
     */
    public array $searchesAsked = [];

    /**
     * @var array<int, CategoryFactInterface>
     */
    private array $categories = [];

    /**
     * @param list<CategoryFactInterface> $categories
     * @param array<int,string> $paths category ID → its path of URL keys
     * @param array<int,string> $addresses category ID → the address the default store view serves it at
     * @param int $root
     */
    public function __construct(
        array $categories = [],
        private readonly array $paths = [],
        private readonly array $addresses = [],
        private readonly int $root = 2
    ) {
        foreach ($categories as $category) {
            $this->categories[$category->getId()] = $category;
        }
    }

    public function get(int $storeId, int $categoryId): ?CategoryFactInterface
    {
        return $this->categories[$categoryId] ?? null;
    }

    public function below(int $storeId, int $categoryId, int $depth): array
    {
        $below = [];
        foreach ($this->categories as $category) {
            if ($category->isActive()) {
                $below[$category->getParentId()][] = $category;
            }
        }

        return $below;
    }

    public function rootOf(int $storeId): int
    {
        return $this->root;
    }

    public function named(int $storeId, string $words, int $limit): array
    {
        $this->searchesAsked[] = $words . '/' . $storeId . '/' . $limit;
        $found = [];
        foreach ($this->categories as $category) {
            if ($category->isActive() && stripos($category->getName(), $words) !== false) {
                $found[] = $category;
            }
        }
        usort(
            $found,
            static fn (CategoryFactInterface $one, CategoryFactInterface $other): int
                => [$one->getName(), $one->getId()] <=> [$other->getName(), $other->getId()]
        );

        return array_slice($found, 0, max(0, $limit));
    }

    public function namesOf(int $storeId, array $categoryIds): array
    {
        $names = [];
        foreach ($categoryIds as $categoryId) {
            $category = $this->categories[$categoryId] ?? null;
            if ($category !== null) {
                $names[$categoryId] = $category->getName();
            }
        }

        return $names;
    }

    public function every(int $storeId): array
    {
        return array_values($this->categories);
    }

    public function ownNamed(int $storeId): array
    {
        return $this->ownNamed;
    }

    public function pathOf(int $categoryId): ?string
    {
        return $this->paths[$categoryId] ?? null;
    }

    public function addressOf(int $categoryId): string
    {
        return $this->addresses[$categoryId] ?? '';
    }

    public function idOfPath(string $path): ?int
    {
        $this->pathsAsked[] = $path;
        $id = array_search($path, $this->paths, true);

        return is_int($id) ? $id : null;
    }
}
