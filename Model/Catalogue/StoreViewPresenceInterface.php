<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * Whether an id is a store view of this shop that shoppers visit
 */
interface StoreViewPresenceInterface
{
    /**
     * Whether the shop has a store view with this id that shoppers visit; the admin's is none
     *
     * @param int $storeId
     * @return bool
     */
    public function exists(int $storeId): bool;
}
