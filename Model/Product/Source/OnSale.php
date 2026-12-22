<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Product\Source;

use Hryvinskyi\MegaMenu\Model\Catalogue\Adapter\BranchProducts;
use Hryvinskyi\MegaMenu\Model\Catalogue\StockDisplayInterface;
use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\ProductSourceInterface;
use Magento\Catalog\Model\Indexer\Product\Price\PriceTableResolver;
use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Model\Indexer\CustomerGroupDimensionProvider;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Indexer\DimensionFactory;
use Magento\Store\Model\Indexer\WebsiteDimensionProvider;

/**
 * On sale: the products whose final price is below their regular price, the largest reduction first
 *
 * The prices are the price index's for the store view's website and customers who are not logged in, so a special
 * price counts while it is in effect on the day the prices were last indexed, and a catalogue price rule for those
 * customers counts as well. The reduction is taken in percent of the regular price; equal reductions go by product
 * ID, the lower first, so two writes of an unchanged shop choose the same products in the same order. One query.
 */
class OnSale implements ProductSourceInterface
{
    private const CODE = 'sale';
    private const PRICE_INDEX = 'catalog_product_index_price';

    /**
     * @param ResourceConnection $resource
     * @param RowValues $rows
     * @param BranchProducts $products
     * @param StockDisplayInterface $stock
     * @param PriceTableResolver $priceTables
     * @param DimensionFactory $dimensions
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly RowValues $rows,
        private readonly BranchProducts $products,
        private readonly StockDisplayInterface $stock,
        private readonly PriceTableResolver $priceTables,
        private readonly DimensionFactory $dimensions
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
        return (string)__('On sale');
    }

    /**
     * @inheritDoc
     */
    public function productIds(WriteContextInterface $context, int $categoryId, int $limit): array
    {
        $websiteId = $context->getWebsiteId();
        $guests = GroupInterface::NOT_LOGGED_IN_ID;
        $connection = $this->resource->getConnection();
        $prices = $this->priceTables->resolve(self::PRICE_INDEX, [
            $this->dimensions->create(WebsiteDimensionProvider::DIMENSION_NAME, (string)$websiteId),
            $this->dimensions->create(CustomerGroupDimensionProvider::DIMENSION_NAME, (string)$guests),
        ]);
        $select = $connection->select()
            ->from(
                ['listed' => $this->products->select(
                    $context->getStoreId(),
                    $categoryId,
                    $this->stock->hidesOutOfStock()
                )],
                [
                    'product_id' => 'listed.product_id',
                    'reduction' => '((price.price - price.final_price) / price.price)',
                ]
            )
            ->join(
                ['price' => $prices],
                implode(' AND ', [
                    'price.entity_id = listed.product_id',
                    $connection->quoteInto('price.website_id = ?', $websiteId),
                    $connection->quoteInto('price.customer_group_id = ?', $guests),
                ]),
                []
            )
            ->where('price.price > ?', 0)
            ->where('price.final_price < price.price')
            ->order(['reduction DESC', 'listed.product_id ASC'])
            ->limit($limit);

        return $this->rows->ints($connection->fetchCol($select));
    }
}
