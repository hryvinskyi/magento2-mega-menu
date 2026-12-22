<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * Every category one store view has, switched on or off, and which of them it names in its own words
 *
 * The wider role of ShownCategoriesInterface: whoever lists the whole catalogue for a person to choose from also
 * lists the categories the store view does not show, so a part that links to one can still be named, while whoever
 * writes a menu reads only those it shows.
 */
interface CatalogueCategoriesInterface extends ShownCategoriesInterface
{
    /**
     * Every category below a store view's root category, switched on or off
     *
     * @param int $storeId
     * @return list<CategoryFactInterface> Level by level from the top, the categories under one category in the
     *         catalogue's order
     */
    public function every(int $storeId): array;

    /**
     * The categories below a store view's root category whose name the store view sets itself
     *
     * @param int $storeId
     * @return list<int> Their IDs
     */
    public function ownNamed(int $storeId): array;
}
