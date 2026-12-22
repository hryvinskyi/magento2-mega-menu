<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\Rule;

use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StockDisplayInterface;
use Hryvinskyi\MegaMenu\Model\Write\WriteSession;

/**
 * The number of products a category's page lists: those in stock where the shop keeps out-of-stock products off its
 * category pages, every listed product where it shows them
 */
class ListedNumber
{
    /**
     * @param WriteSession $session
     * @param StockDisplayInterface $stock
     */
    public function __construct(
        private readonly WriteSession $session,
        private readonly StockDisplayInterface $stock
    ) {
    }

    /**
     * The number of products the category's page lists
     *
     * @param int $storeId
     * @param int $categoryId
     * @return int
     */
    public function of(int $storeId, int $categoryId): int
    {
        return $this->in($this->session->availabilityOf($storeId, $categoryId));
    }

    /**
     * The number of products the page of a category lists, given what the category holds
     *
     * @param AvailabilityInterface $availability
     * @return int
     */
    public function in(AvailabilityInterface $availability): int
    {
        return $this->stock->hidesOutOfStock() ? $availability->getInStockCount() : $availability->getListedCount();
    }
}
