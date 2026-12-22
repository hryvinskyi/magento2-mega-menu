<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Product\ProductGlimpse;
use Hryvinskyi\MegaMenu\Model\Product\RightNow;
use Hryvinskyi\MegaMenu\Model\Product\RightNowFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Product\ProductGlimpseInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Product\RightNowInterface;
use Hryvinskyi\MegaMenuApi\Api\Product\RightNowRefusal;

/**
 * Creates what a screen is told a products block would show today, as the generated factories would
 */
class RightNowFactoryFake implements RightNowFactoryInterface
{
    public function glimpse(int $id, string $name, string $url, ?string $imageUrl): ProductGlimpseInterface
    {
        return new ProductGlimpse($id, $name, $url, $imageUrl);
    }

    public function rightNow(array $products, ?RightNowRefusal $refusal): RightNowInterface
    {
        return new RightNow($products, $refusal);
    }
}
