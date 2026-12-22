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
 * What a products block would show today, or why there is nothing to give
 */
class RightNow implements RightNowInterface
{
    /**
     * The refusal defaults to none: a null passed to a generated factory is dropped where the wiring is compiled
     *
     * @param list<ProductGlimpseInterface> $products
     * @param RightNowRefusal|null $refusal
     */
    public function __construct(
        private readonly array $products,
        private readonly ?RightNowRefusal $refusal = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getProducts(): array
    {
        return $this->products;
    }

    /**
     * @inheritDoc
     */
    public function getRefusal(): ?RightNowRefusal
    {
        return $this->refusal;
    }
}
