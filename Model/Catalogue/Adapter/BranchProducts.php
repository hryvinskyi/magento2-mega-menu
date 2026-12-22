<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Adapter;

use Magento\Framework\DB\Select;

/**
 * The products a category stands for when a block shows a few of them, as a select of their IDs (`product_id`) to
 * join: those its page lists, and with a category whose page lists only its own, those the pages below it list too
 */
class BranchProducts
{
    /**
     * @param BranchCategories $branches
     * @param ListedProducts $listed
     */
    public function __construct(
        private readonly BranchCategories $branches,
        private readonly ListedProducts $listed
    ) {
    }

    /**
     * A select of the IDs of the products, one row each
     *
     * @param int $storeId
     * @param int $categoryId
     * @param bool $inStockOnly keep only the products in stock in the store view's website
     * @return Select
     */
    public function select(int $storeId, int $categoryId, bool $inStockOnly): Select
    {
        return $this->listed->select($storeId, $this->branches->of($storeId, $categoryId), $inStockOnly);
    }
}
