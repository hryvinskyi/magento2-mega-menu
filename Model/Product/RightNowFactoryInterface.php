<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Product;

use Hryvinskyi\MegaMenuApi\Api\Data\Product\ProductGlimpseInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Product\RightNowInterface;
use Hryvinskyi\MegaMenuApi\Api\Product\RightNowRefusal;

/**
 * Creates what a screen is told a products block would show today; each method creates one object from its arguments
 * and computes nothing
 */
interface RightNowFactoryInterface
{
    /**
     * A product as a screen names it
     *
     * @param int $id
     * @param string $name
     * @param string $url
     * @param string|null $imageUrl null when it has no picture
     * @return ProductGlimpseInterface
     */
    public function glimpse(int $id, string $name, string $url, ?string $imageUrl): ProductGlimpseInterface;

    /**
     * The products a block would show, or why there are none to give
     *
     * @param list<ProductGlimpseInterface> $products
     * @param RightNowRefusal|null $refusal
     * @return RightNowInterface
     */
    public function rightNow(array $products, ?RightNowRefusal $refusal): RightNowInterface;
}
