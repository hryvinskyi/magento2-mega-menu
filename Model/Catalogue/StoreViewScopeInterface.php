<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * Where a store view sits: the code titles are typed for it under, and the website it belongs to
 */
interface StoreViewScopeInterface
{
    /**
     * The store view's code, the key a title is typed under for it
     *
     * @param int $storeId
     * @return string
     */
    public function codeOf(int $storeId): string;

    /**
     * The website the store view belongs to
     *
     * @param int $storeId
     * @return int
     */
    public function websiteOf(int $storeId): int;
}
