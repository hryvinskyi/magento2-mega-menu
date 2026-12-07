<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * What the engine needs to know about the values the products of a category have
 */
interface AttributeValuesReaderInterface
{
    /**
     * The values of a filterable attribute that products listed in a category have
     *
     * A product is listed when the category's page in the store view shows it: enabled, in the store view's
     * website, visible in the catalogue.
     *
     * @param int $storeId
     * @param int $categoryId
     * @param string $attributeCode
     * @param bool $inStockOnly Count only products in stock in the store view's website
     * @return list<AttributeValueFactInterface> In the attribute's own option order; empty when the attribute does
     *         not exist or is not filterable
     */
    public function valuesIn(int $storeId, int $categoryId, string $attributeCode, bool $inStockOnly): array;
}
