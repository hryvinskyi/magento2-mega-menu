<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Adapter;

use Hryvinskyi\MegaMenu\Model\Catalogue\ProductGlimpsesInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreAddressInterface;
use Hryvinskyi\MegaMenu\Model\Product\RightNowFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;

/**
 * Reads products from the catalogue with one collection set to the store view: their names there, the address the
 * store view's URL rewrite gives their page, and the picture a product list shows them with
 *
 * The address is built from the store view's base address, so it is the storefront's whichever area asks. A product
 * without a URL rewrite is served at the catalogue's own product address; a product without a picture has none.
 */
class ProductGlimpses implements ProductGlimpsesInterface
{
    private const ADDRESS_WITHOUT_REWRITE = 'catalog/product/view/id/';
    private const PICTURE = 'small_image';
    private const NO_PICTURE = 'no_selection';
    private const PICTURE_FOLDER = 'catalog/product/';

    /**
     * @param CollectionFactory $collections
     * @param StoreAddressInterface $addresses
     * @param RightNowFactoryInterface $answers
     * @param RowValues $rows
     */
    public function __construct(
        private readonly CollectionFactory $collections,
        private readonly StoreAddressInterface $addresses,
        private readonly RightNowFactoryInterface $answers,
        private readonly RowValues $rows
    ) {
    }

    /**
     * @inheritDoc
     */
    public function of(int $storeId, array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }
        $products = $this->collections->create();
        $products->setStoreId($storeId)
            ->addIdFilter($productIds)
            ->addAttributeToSelect(['name', self::PICTURE])
            ->addUrlRewrite();

        $base = $this->addresses->baseUrl($storeId);
        $media = $this->addresses->mediaUrl($storeId);
        $glimpses = [];
        foreach ($products->getItems() as $product) {
            $values = $product instanceof Product ? $product->getData() : null;
            if (!is_array($values)) {
                continue;
            }
            $id = $this->rows->int($values, 'entity_id');
            $path = $this->rows->text($values, 'request_path');
            $picture = $this->rows->text($values, self::PICTURE);
            $glimpses[$id] = $this->answers->glimpse(
                $id,
                $this->rows->text($values, 'name'),
                $base . ($path === '' ? self::ADDRESS_WITHOUT_REWRITE . $id : $path),
                $picture === '' || $picture === self::NO_PICTURE
                    ? null
                    : $media . self::PICTURE_FOLDER . ltrim($picture, '/')
            );
        }

        return $glimpses;
    }
}
