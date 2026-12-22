<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Product\Source;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\Adapter\BranchProducts;
use Hryvinskyi\MegaMenu\Model\Catalogue\StockDisplayInterface;
use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\ProductSourceInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Sales\Model\Order;

/**
 * Best sellers: the products ordered in the store view in the last thirty days, by quantity ordered, most first
 *
 * An order counts from the instant it was placed; a cancelled order does not count. A product sold as a part of
 * another — the child of a configurable product, a product of a bundle — is not counted on its own: the product
 * ordered counts once, as itself. Equal quantities go by product ID, the lower first, so two writes of an unchanged
 * shop choose the same products in the same order. One query.
 */
class BestSellers implements ProductSourceInterface
{
    private const CODE = 'best';
    private const DAYS = 30;

    /**
     * @param ResourceConnection $resource
     * @param RowValues $rows
     * @param BranchProducts $products
     * @param StockDisplayInterface $stock
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly RowValues $rows,
        private readonly BranchProducts $products,
        private readonly StockDisplayInterface $stock,
        private readonly UtcClockInterface $clock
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
        return (string)__('Best sellers');
    }

    /**
     * @inheritDoc
     */
    public function productIds(WriteContextInterface $context, int $categoryId, int $limit): array
    {
        $storeId = $context->getStoreId();
        $since = $this->clock->now()->modify(sprintf('-%d days', self::DAYS))->format('Y-m-d H:i:s');
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(
                ['placed' => $this->resource->getTableName('sales_order')],
                []
            )
            ->join(
                ['item' => $this->resource->getTableName('sales_order_item')],
                'item.order_id = placed.entity_id AND item.parent_item_id IS NULL',
                []
            )
            ->join(
                ['listed' => $this->products->select($storeId, $categoryId, $this->stock->hidesOutOfStock())],
                'listed.product_id = item.product_id',
                ['product_id' => 'listed.product_id']
            )
            ->columns(['ordered' => 'SUM(item.qty_ordered)'])
            ->where('placed.store_id = ?', $storeId)
            ->where('placed.created_at >= ?', $since)
            ->where('placed.state <> ?', Order::STATE_CANCELED)
            ->group('listed.product_id')
            ->order(['ordered DESC', 'listed.product_id ASC'])
            ->limit($limit);

        return $this->rows->ints($connection->fetchCol($select));
    }
}
