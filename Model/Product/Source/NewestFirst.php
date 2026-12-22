<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Product\Source;

use Hryvinskyi\Clock\Api\StoreClocksInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\Adapter\BranchProducts;
use Hryvinskyi\MegaMenu\Model\Catalogue\StockDisplayInterface;
use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\ProductSourceInterface;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;
use Magento\Framework\EntityManager\MetadataPool;

/**
 * Newest first: the products marked as new on the store's date, then the most recently created
 *
 * A product is marked as new when it has a "Set Product as New" date and the store's date lies within its dates: a
 * start on that day or before, an end on that day or after, a missing end or start open. The value of the store
 * view stands before the default one. Among the products marked as new, and among the others, the most recently
 * created comes first; products created in the same second go by ID, the higher first, so two writes of an
 * unchanged shop choose the same products in the same order. One query.
 */
class NewestFirst implements ProductSourceInterface
{
    private const CODE = 'new';
    private const ALL_STORE_VIEWS = 0;

    /**
     * @param ResourceConnection $resource
     * @param RowValues $rows
     * @param BranchProducts $products
     * @param StockDisplayInterface $stock
     * @param StoreClocksInterface $clocks
     * @param EavConfig $eavConfig
     * @param MetadataPool $metadata
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly RowValues $rows,
        private readonly BranchProducts $products,
        private readonly StockDisplayInterface $stock,
        private readonly StoreClocksInterface $clocks,
        private readonly EavConfig $eavConfig,
        private readonly MetadataPool $metadata
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string)__('Newest first');
    }

    /**
     * @inheritDoc
     */
    public function productIds(WriteContextInterface $context, int $categoryId, int $limit): array
    {
        $storeId = $context->getStoreId();
        $today = $this->clocks->forStore($storeId)->now()->format('Y-m-d');
        $select = $this->resource->getConnection()->select()
            ->from(
                ['listed' => $this->products->select($storeId, $categoryId, $this->stock->hidesOutOfStock())],
                [
                    'product_id' => 'listed.product_id',
                    'is_new' => '(CASE WHEN (COALESCE(from_view.value, from_all.value) IS NOT NULL'
                        . ' OR COALESCE(to_view.value, to_all.value) IS NOT NULL)'
                        . ' AND (COALESCE(from_view.value, from_all.value) IS NULL'
                        . ' OR COALESCE(from_view.value, from_all.value) <= :day_ends)'
                        . ' AND (COALESCE(to_view.value, to_all.value) IS NULL'
                        . ' OR COALESCE(to_view.value, to_all.value) >= :day_starts)'
                        . ' THEN 1 ELSE 0 END)',
                ]
            )
            ->join(
                ['product' => $this->resource->getTableName('catalog_product_entity')],
                'product.entity_id = listed.product_id',
                []
            );
        $this->joinDate($select, 'news_from_date', 'from', $storeId);
        $this->joinDate($select, 'news_to_date', 'to', $storeId);
        $select->order(['is_new DESC', 'product.created_at DESC', 'product.entity_id DESC'])->limit($limit);

        return $this->rows->ints($this->resource->getConnection()->fetchCol(
            $select,
            [':day_starts' => $today . ' 00:00:00', ':day_ends' => $today . ' 23:59:59']
        ));
    }

    /**
     * Join a date of the product, its value for the store view (`<alias>_view`) and its default (`<alias>_all`)
     *
     * @param Select $select
     * @param string $attributeCode
     * @param string $alias
     * @param int $storeId
     * @return void
     */
    private function joinDate(Select $select, string $attributeCode, string $alias, int $storeId): void
    {
        $attribute = $this->eavConfig->getAttribute(Product::ENTITY, $attributeCode);
        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName('catalog_product_entity_datetime');
        $link = $this->metadata->getMetadata(ProductInterface::class)->getLinkField();
        foreach ([$alias . '_all' => self::ALL_STORE_VIEWS, $alias . '_view' => $storeId] as $joined => $store) {
            $select->joinLeft(
                [$joined => $table],
                implode(' AND ', [
                    sprintf('%1$s.%2$s = product.%2$s', $joined, $link),
                    $connection->quoteInto($joined . '.attribute_id = ?', (int)$attribute->getAttributeId()),
                    $connection->quoteInto($joined . '.store_id = ?', $store),
                ]),
                []
            );
        }
    }
}
