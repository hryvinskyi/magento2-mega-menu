<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * How the shop shows stock on its category pages
 */
interface StockDisplayInterface
{
    /**
     * Whether the shop keeps out-of-stock products off its category pages
     *
     * @return bool
     */
    public function hidesOutOfStock(): bool;
}
