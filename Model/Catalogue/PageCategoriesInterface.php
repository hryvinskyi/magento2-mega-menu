<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * Where in the catalogue a page of a store view stands
 */
interface PageCategoriesInterface
{
    /**
     * Get the places of the category or the product an address of the store view shows
     *
     * Only categories the store view shows are answered, and its root category is not among them.
     *
     * @param int $storeId
     * @param string $path The path of the address, such as `/de/bags/totes.html`
     * @return list<list<int>> One path of category IDs for each place, from the top category down; empty for a page
     *         that is no part of the catalogue, and for an address that leads elsewhere
     */
    public function pathsOf(int $storeId, string $path): array;
}
