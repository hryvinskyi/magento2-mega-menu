<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * The store views the shop has: all of them, or those of one website
 */
interface ShopStoreViewsInterface
{
    /**
     * Every store view shoppers visit; the admin's is none
     *
     * @return list<int> In ascending order
     */
    public function all(): array;

    /**
     * The store views of a website
     *
     * @param int $websiteId
     * @return list<int> In ascending order; empty for a website that has none or does not exist
     */
    public function ofWebsite(int $websiteId): array;
}
