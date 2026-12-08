<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * The categories one store view shows, read by name as well as by ID
 *
 * The wider role of ShownCategoriesInterface: whoever offers categories to be chosen needs to look them up by their
 * name and to name the ones they stand under, while whoever writes a menu needs neither. Only the categories the
 * store view shows are ever answered, so the store view's own root category is not among them.
 */
interface SearchedCategoriesInterface extends ShownCategoriesInterface
{
    /**
     * The categories a store view shows whose name holds the words
     *
     * @param int $storeId
     * @param string $words As a person typed them; the whole of them must stand somewhere in the name
     * @param int $limit The greatest number of categories to answer
     * @return list<CategoryFactInterface> By name, then by ID, so the same words always answer in one order
     */
    public function named(int $storeId, string $words, int $limit): array;

    /**
     * The names some categories have in a store view
     *
     * @param int $storeId
     * @param list<int> $categoryIds
     * @return array<int, string> Category ID → its name there; a category the store view does not show is left out
     */
    public function namesOf(int $storeId, array $categoryIds): array;
}
