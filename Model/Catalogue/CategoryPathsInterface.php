<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * How a category is named so that another shop can read it
 *
 * A category is identified across shops by its path of URL keys below the root category, never by its ID: the ID
 * is a row of this shop's database.
 */
interface CategoryPathsInterface
{
    /**
     * The URL keys from below the root category down to the category, joined by "/", at the default scope
     *
     * @param int $categoryId
     * @return string|null `women/bags`; null when the category is missing, is a root, or lacks a key on its way
     */
    public function pathOf(int $categoryId): ?string;

    /**
     * The address the default store view serves the category at, from the root of the shop
     *
     * @param int $categoryId
     * @return string `/women/bags.html`; '' when the default store view serves it at no address
     */
    public function addressOf(int $categoryId): string;

    /**
     * The category a path of URL keys names
     *
     * Looks under the root category of the default store group first, then under the other roots, lowest ID first.
     *
     * @param string $path URL keys joined by "/", as pathOf() writes them
     * @return int|null Null when no category has the path
     */
    public function idOfPath(string $path): ?int;
}
