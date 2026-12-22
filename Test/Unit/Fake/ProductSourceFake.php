<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\ProductSourceInterface;

/**
 * A way of choosing products that answers, for each category, the products a test lists, best first, cut to the
 * number asked for, and keeps the store view each choice was made for
 */
class ProductSourceFake implements ProductSourceInterface
{
    /**
     * The store view of each choice, in the order they were asked
     *
     * @var list<int>
     */
    public array $storesAsked = [];

    /**
     * @param string $code
     * @param array<int, list<int>> $products category ID → product IDs, best first
     */
    public function __construct(
        private readonly string $code = 'picked',
        public array $products = []
    ) {
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getLabel(): string
    {
        return 'Picked by hand';
    }

    public function productIds(WriteContextInterface $context, int $categoryId, int $limit): array
    {
        $this->storesAsked[] = $context->getStoreId();

        return array_slice($this->products[$categoryId] ?? [], 0, $limit);
    }
}
