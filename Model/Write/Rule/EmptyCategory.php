<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\Rule;

use Hryvinskyi\MegaMenu\Model\Write\WriteSession;

/**
 * A category is empty when a visitor can buy nothing in it or in any category below it
 *
 * A landing category that holds no product of its own is not empty while a category below it has something to buy.
 * Category groups, tabs, items and links all judge emptiness here.
 */
class EmptyCategory
{
    /**
     * @param WriteSession $session
     */
    public function __construct(private readonly WriteSession $session)
    {
    }

    /**
     * Whether nothing can be bought in the category or below it
     *
     * @param int $storeId
     * @param int $categoryId
     * @return bool
     */
    public function isEmpty(int $storeId, int $categoryId): bool
    {
        return !$this->session->availabilityOf($storeId, $categoryId)->hasStockInBranch();
    }
}
