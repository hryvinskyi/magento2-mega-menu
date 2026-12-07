<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * The language a store view is written in, which decides how its titles are sorted
 */
interface StoreViewLocaleInterface
{
    /**
     * The locale the store view is written in, as its setting names it
     *
     * @param int $storeId
     * @return string such as `uk_UA`; '' when none is set
     */
    public function localeOf(int $storeId): string;
}
