<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

use Hryvinskyi\MegaMenu\Model\Catalogue\AttributeValuesReaderInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\ShownCategoriesInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StockDisplayInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewPresenceInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\FilterValuesInterface;

/**
 * Reads one selection with the same option reader and stock policy as the filter links writer.
 */
class FilterValues implements FilterValuesInterface
{
    /**
     * @param StoreViewPresenceInterface $stores
     * @param ShownCategoriesInterface $categories
     * @param AttributeValuesReaderInterface $values
     * @param StockDisplayInterface $stock
     */
    public function __construct(
        private readonly StoreViewPresenceInterface $stores,
        private readonly ShownCategoriesInterface $categories,
        private readonly AttributeValuesReaderInterface $values,
        private readonly StockDisplayInterface $stock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function of(int $storeId, int $categoryId, string $attribute): array
    {
        if (!$this->stores->exists($storeId) || !$this->categories->get($storeId, $categoryId)?->isActive()) {
            return [];
        }

        return $this->values->valuesIn($storeId, $categoryId, $attribute, $this->stock->hidesOutOfStock());
    }
}
