<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Product\Factory;

use Hryvinskyi\MegaMenu\Model\Product\ProductGlimpseFactory;
use Hryvinskyi\MegaMenu\Model\Product\RightNowFactory;
use Hryvinskyi\MegaMenu\Model\Product\RightNowFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Product\ProductGlimpseInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Product\RightNowInterface;
use Hryvinskyi\MegaMenuApi\Api\Product\RightNowRefusal;

/**
 * Delegates to the generated factories of what a screen is told a products block would show today
 */
class RightNowFactoryAdapter implements RightNowFactoryInterface
{
    /**
     * @param ProductGlimpseFactory $glimpses
     * @param RightNowFactory $answers
     */
    public function __construct(
        private readonly ProductGlimpseFactory $glimpses,
        private readonly RightNowFactory $answers
    ) {
    }

    /**
     * @inheritDoc
     */
    public function glimpse(int $id, string $name, string $url, ?string $imageUrl): ProductGlimpseInterface
    {
        return $this->glimpses->create(['id' => $id, 'name' => $name, 'url' => $url, 'imageUrl' => $imageUrl]);
    }

    /**
     * @inheritDoc
     */
    public function rightNow(array $products, ?RightNowRefusal $refusal): RightNowInterface
    {
        return $this->answers->create(['products' => $products, 'refusal' => $refusal]);
    }
}
