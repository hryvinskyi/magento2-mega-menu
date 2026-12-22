<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * What the shop calls a store view
 */
interface StoreViewNameInterface
{
    /**
     * The name the shop's owner gave the store view
     *
     * @param int $storeId
     * @return string such as `Polski`
     */
    public function nameOf(int $storeId): string;
}
