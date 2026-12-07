<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Adapter;

use Magento\Catalog\Model\ResourceModel\Category\Collection;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory;

/**
 * Builds the catalogue queries the readers of categories ask: a collection set to a store view, and a column of
 * an attribute's value in that store view
 */
class CategoryCollections
{
    private const ENTITY = 'catalog_category';

    /**
     * @param CollectionFactory $collections
     */
    public function __construct(private readonly CollectionFactory $collections)
    {
    }

    /**
     * A new collection of categories of a store view
     *
     * @param int $storeId
     * @return Collection
     */
    public function ofStoreView(int $storeId): Collection
    {
        $categories = $this->collections->create();
        $categories->setStoreId($storeId);

        return $categories;
    }

    /**
     * Add an attribute's value in the store view, the default value where the store view sets none, as a column
     *
     * @param Collection $categories
     * @param string $code
     * @param int $storeId
     * @return void
     */
    public function joinValue(Collection $categories, string $code, int $storeId): void
    {
        $categories->joinAttribute($code, self::ENTITY . '/' . $code, 'entity_id', null, 'left', $storeId);
    }
}
