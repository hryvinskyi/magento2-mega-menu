<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Adapter;

use Magento\Catalog\Model\Indexer\Category\Product\TableMaintainer;
use Magento\Catalog\Model\Product\Visibility;
use Magento\CatalogInventory\Model\ResourceModel\Stock\Status;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\Model\Website;

/**
 * The products the pages of some categories list in a store view, as a select of their IDs (`product_id`) to join
 *
 * They are what the store view's category index holds for the categories with a visibility in the catalogue; that
 * index already holds only enabled products of the store view's website and, for an anchor category, those of the
 * categories below it. Asked for products in stock only, it keeps those the platform's own stock join marks as
 * salable for the website, the join an inventory implementation that keeps the stock elsewhere adapts. That join
 * names its column differently from one implementation to the next, so it is read from the select it is added to,
 * and the products are kept one level up.
 */
class ListedProducts
{
    private const CATALOGUE_VISIBILITIES = [Visibility::VISIBILITY_IN_CATALOG, Visibility::VISIBILITY_BOTH];

    /**
     * The column the platform's stock join adds: 1 when the product can be sold
     */
    private const SALABLE = 'is_salable';

    /**
     * @param ResourceConnection $resource
     * @param TableMaintainer $indexTables
     * @param Status $stockStatuses
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly TableMaintainer $indexTables,
        private readonly Status $stockStatuses,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * A select of the IDs of the products the categories' pages list, one row each
     *
     * @param int $storeId
     * @param non-empty-list<int> $categoryIds
     * @param bool $inStockOnly keep only the products in stock in the store view's website
     * @return Select
     */
    public function select(int $storeId, array $categoryIds, bool $inStockOnly): Select
    {
        $connection = $this->resource->getConnection();
        $listed = $connection->select()
            ->from(['listing' => $this->indexTables->getMainTable($storeId)], ['product_id'])
            ->where('listing.store_id = ?', $storeId)
            ->where('listing.category_id IN (?)', $categoryIds)
            ->where('listing.visibility IN (?)', self::CATALOGUE_VISIBILITIES)
            ->distinct();
        if (!$inStockOnly) {
            return $listed;
        }
        $listed->join(
            ['e' => $this->resource->getTableName('catalog_product_entity')],
            'e.entity_id = listing.product_id',
            []
        );
        $this->stockStatuses->addStockStatusToSelect($listed, $this->website($storeId));

        return $connection->select()
            ->from(['stocked' => $listed], ['product_id'])
            ->where('stocked.' . self::SALABLE . ' = ?', 1);
    }

    /**
     * The website of a store view, as the platform's stock join takes it
     *
     * @param int $storeId
     * @return Website
     * @throws \UnexpectedValueException when the store manager answers with another kind of website
     */
    private function website(int $storeId): Website
    {
        $website = $this->storeManager->getWebsite($this->storeManager->getStore($storeId)->getWebsiteId());
        if (!$website instanceof Website) {
            throw new \UnexpectedValueException('The store view\'s website is not one the stock status join reads.');
        }

        return $website;
    }
}
