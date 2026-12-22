<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Catalogue\ProductGlimpsesInterface;
use Hryvinskyi\MegaMenu\Model\Product\ProductGlimpse;

/**
 * Products a test names, the same in every store view: product <id> is called "Product <id>", is served at
 * `product-<id>.html` and shows `<id>.jpg`; a product a test leaves out is one the store view does not have
 */
class ProductGlimpsesFake implements ProductGlimpsesInterface
{
    /**
     * @param list<int> $products the IDs of the products the store view has
     */
    public function __construct(private readonly array $products = [])
    {
    }

    public static function name(int $id): string
    {
        return 'Product ' . $id;
    }

    public static function url(int $id): string
    {
        return ReferenceKindsFixture::BASE . 'product-' . $id . '.html';
    }

    public static function image(int $id): string
    {
        return 'https://shop.test/media/catalog/product/' . $id . '.jpg';
    }

    public function of(int $storeId, array $productIds): array
    {
        $glimpses = [];
        foreach (array_intersect($this->products, $productIds) as $id) {
            $glimpses[$id] = new ProductGlimpse($id, self::name($id), self::url($id), self::image($id));
        }

        return $glimpses;
    }
}
