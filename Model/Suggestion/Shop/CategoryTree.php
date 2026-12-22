<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Shop;

use Hryvinskyi\MegaMenu\Model\Suggestion\SignalsInterface;

/**
 * The way through a store view's categories, from their parents
 *
 * @phpstan-import-type Category from SignalsInterface
 */
class CategoryTree
{
    /**
     * Get the parent of every category
     *
     * @param list<Category> $categories
     * @return array<int,int> Category ID → the one it stands under
     */
    public function parents(array $categories): array
    {
        return array_column($categories, 'parent', 'id');
    }

    /**
     * Get the way down to a category
     *
     * @param array<int,int> $parents
     * @param int $category
     * @return list<int> From the top category to the category itself; empty for one that is not there
     */
    public function path(array $parents, int $category): array
    {
        $path = [];
        while (isset($parents[$category]) && !in_array($category, $path, true)) {
            $path[] = $category;
            $category = $parents[$category];
        }

        return array_reverse($path);
    }

    /**
     * Write the way down to a category in names
     *
     * @param array<int,int> $parents
     * @param int $category
     * @param array<int,string> $names
     * @return string Such as `Accessories › Straps`
     */
    public function named(array $parents, int $category, array $names): string
    {
        return implode(' › ', array_map(
            static fn (int $id): string => $names[$id] ?? '',
            $this->path($parents, $category)
        ));
    }

    /**
     * Count the clicks from one category to another, up to the category both stand under and down again
     *
     * @param array<int,int> $parents
     * @param int $from
     * @param int $to
     * @return int
     */
    public function distance(array $parents, int $from, int $to): int
    {
        $one = $this->path($parents, $from);
        $other = $this->path($parents, $to);
        $shared = 0;
        while (isset($one[$shared], $other[$shared]) && $one[$shared] === $other[$shared]) {
            $shared++;
        }

        return count($one) + count($other) - 2 * $shared;
    }
}
