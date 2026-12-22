<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Product;

use Hryvinskyi\Clock\Test\Integration\Fixture\FixedUtcTime;
use Hryvinskyi\MegaMenu\Model\Storage\LastInsertedId;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\Data\Product\ProductGlimpseInterface;
use Hryvinskyi\MegaMenuApi\Api\Product\ProductsRightNowInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Model\AbstractModel;
use Magento\Sales\Model\Order;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * What a products block would show today, over the real product sources and catalogue, through the container's
 * wiring: on 15 June 2026 the best sellers of a category, named as the default store view names them
 */
#[DbIsolation(true)]
class ProductsRightNowTest extends TestCase
{
    private const STORE_VIEW = 1;
    private const NOW = '2026-06-15 12:00:00';
    private const PICTURE = '/m/m/mm-right-now-tote.jpg';

    #[
        DataFixture(CategoryFixture::class, as: 'bags'),
        DataFixture(
            ProductFixture::class,
            ['category_ids' => ['$bags.id$'], 'name' => 'Market tote', 'url_key' => 'mm-right-now-tote'],
            as: 'tote'
        ),
    ]
    public function testTheBestSellersOfACategoryAreNamedWithTheirAddressAndPicture(): void
    {
        $clock = FixedUtcTime::setTo(self::NOW);
        try {
            $tote = $this->id('tote');
            $bags = $this->id('bags');
            $this->pictureOf($tote, self::PICTURE);
            $this->orderedOn('2026-06-12 09:00:00', $tote);
            Objects::get(IndexerRegistry::class)->get('catalog_category_product')->reindexList([$bags]);
            $menu = Menus::stored('mm_right_now', 'Right now', [self::STORE_VIEW]);

            $rightNow = Objects::get(ProductsRightNowInterface::class)
                ->of($menu->getId(), self::STORE_VIEW, 'best', $bags, 2);
        } finally {
            $clock->restore();
        }

        self::assertNull($rightNow->getRefusal());
        self::assertSame(
            [[$tote, 'Market tote']],
            array_map(
                static fn (ProductGlimpseInterface $product): array => [$product->getId(), $product->getName()],
                $rightNow->getProducts()
            )
        );
        $glimpse = $rightNow->getProducts()[0];
        self::assertStringEndsWith('/mm-right-now-tote' . $this->suffix(), $glimpse->getUrl());
        self::assertStringEndsWith('/catalog/product' . self::PICTURE, (string)$glimpse->getImageUrl());
    }

    /**
     * Give a product the picture a product list shows it with
     */
    private function pictureOf(int $productId, string $path): void
    {
        $attribute = Objects::get(EavConfig::class)->getAttribute(Product::ENTITY, 'small_image');
        $resource = Objects::get(ResourceConnection::class);
        $resource->getConnection()->insertOnDuplicate(
            $resource->getTableName('catalog_product_entity_varchar'),
            [
                'attribute_id' => (int)$attribute->getAttributeId(),
                'store_id' => 0,
                'entity_id' => $productId,
                'value' => $path,
            ],
            ['value']
        );
    }

    /**
     * Place an order of the default store view for one of a product
     */
    private function orderedOn(string $createdAt, int $productId): void
    {
        $resource = Objects::get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $connection->insert($resource->getTableName('sales_order'), [
            'state' => Order::STATE_PROCESSING,
            'status' => Order::STATE_PROCESSING,
            'store_id' => self::STORE_VIEW,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
        $connection->insert($resource->getTableName('sales_order_item'), [
            'order_id' => Objects::get(LastInsertedId::class)->of($connection),
            'store_id' => self::STORE_VIEW,
            'product_id' => $productId,
            'product_type' => 'simple',
            'sku' => 'mm-right-now-tote',
            'name' => 'Market tote',
            'qty_ordered' => 1,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    private function suffix(): string
    {
        $suffix = Objects::get(ScopeConfigInterface::class)->getValue(
            'catalog/seo/product_url_suffix',
            ScopeInterface::SCOPE_STORE
        );

        return is_string($suffix) ? $suffix : '';
    }

    private function id(string $fixture): int
    {
        $object = DataFixtureStorageManager::getStorage()->get($fixture);
        self::assertInstanceOf(AbstractModel::class, $object);
        $id = $object->getId();
        self::assertIsNumeric($id);

        return (int)$id;
    }
}
