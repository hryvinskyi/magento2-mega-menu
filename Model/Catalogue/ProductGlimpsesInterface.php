<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

use Hryvinskyi\MegaMenuApi\Api\Data\Product\ProductGlimpseInterface;

/**
 * Products as a screen names them in one store view
 */
interface ProductGlimpsesInterface
{
    /**
     * Name some products in a store view
     *
     * @param int $storeId
     * @param list<int> $productIds
     * @return array<int, ProductGlimpseInterface> Product ID → the product; a product the store view does not have is
     *         left out
     */
    public function of(int $storeId, array $productIds): array;
}
