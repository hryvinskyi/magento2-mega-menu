<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Catalogue\StockDisplayInterface;

/**
 * Whether the shop keeps out-of-stock products off its category pages, as a test sets it
 */
class StockDisplayFake implements StockDisplayInterface
{
    public function __construct(public bool $hides = true)
    {
    }

    public function hidesOutOfStock(): bool
    {
        return $this->hides;
    }
}
