<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Product\Source;

use Hryvinskyi\Clock\Api\StoreClocksInterface;
use Hryvinskyi\Clock\Test\Integration\Fixture\FixedUtcTime;
use Hryvinskyi\MegaMenu\Model\Product\Source\ProductSources;
use Hryvinskyi\MegaMenu\Model\Storage\LastInsertedId;
use Hryvinskyi\MegaMenu\Model\Write\WriteContextFactoryInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Model\AbstractModel;
use Magento\Sales\Model\Order;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The three ways of choosing products, over one catalogue, on 15 June 2026 at noon, while the shop hides
 * out-of-stock products
 *
 * The category lists four products priced 10: `marked` is new from 14 to 20 June, sells at 5 and was ordered once
 * on 12 June; `ended` was ordered five times on 10 June and its special price of 6 ended yesterday; `old` sells at 9
 * and was ordered nine times on 6 May, forty days before; `cancelled` is the latest created and its only order, of
 * nine, was cancelled. On 11 June `marked` was ordered once more as a product made of a choice of others, the
 * choice being fifty of `old`, which is not counted on its own. Three products are marked new, sell at 1 and were
 * ordered twenty times on 10 June, yet the category's page lists none of them: one is in another category, one is
 * not visible on its own, one is out of stock.
 */
#[DbIsolation(true)]
class ProductSourcesTest extends TestCase
{
    private const STORE_VIEW = 1;
    private const WEBSITE = 1;
    private const NOW = '2026-06-15 12:00:00';
    private const NEW_DATES = ['news_from_date' => '2026-06-14 00:00:00', 'news_to_date' => '2026-06-20 00:00:00'];
    private const ON_SALE_AT_ONE = ['custom_attributes' => ['special_price' => 1]];

    #[
        Config('cataloginventory/options/show_out_of_stock', 0),
        DataFixture(CategoryFixture::class, as: 'category'),
        DataFixture(CategoryFixture::class, as: 'another'),
        DataFixture(
            ProductFixture::class,
            ['category_ids' => ['$category.id$'], 'custom_attributes' => ['special_price' => 5]] + self::NEW_DATES,
            as: 'marked'
        ),
        DataFixture(
            ProductFixture::class,
            ['category_ids' => ['$category.id$'], 'custom_attributes' => ['special_price' => 6]],
            as: 'ended'
        ),
        DataFixture(
            ProductFixture::class,
            ['category_ids' => ['$category.id$'], 'custom_attributes' => ['special_price' => 9]],
            as: 'old'
        ),
        DataFixture(ProductFixture::class, ['category_ids' => ['$category.id$']], as: 'cancelled'),
        DataFixture(
            ProductFixture::class,
            ['category_ids' => ['$another.id$']] + self::ON_SALE_AT_ONE + self::NEW_DATES,
            as: 'elsewhere'
        ),
        DataFixture(
            ProductFixture::class,
            ['category_ids' => ['$category.id$'], 'visibility' => Visibility::VISIBILITY_NOT_VISIBLE]
                + self::ON_SALE_AT_ONE + self::NEW_DATES,
            as: 'notVisible'
        ),
        DataFixture(
            ProductFixture::class,
            [
                'category_ids' => ['$category.id$'],
                'extension_attributes' => ['stock_item' => ['qty' => 0, 'is_in_stock' => false]],
            ] + self::ON_SALE_AT_ONE + self::NEW_DATES,
            as: 'outOfStock'
        ),
    ]
    public function testEachSourceNamesInItsOrderOnlyProductsTheCategorysPageListsAndNoMoreThanAsked(): void
    {
        $this->specialPriceEndedYesterday('ended');
        $this->order('2026-06-12 09:00:00', Order::STATE_NEW, ['marked' => 1]);
        $this->order('2026-06-10 09:00:00', Order::STATE_PROCESSING, ['ended' => 5]);
        $this->order('2026-05-06 09:00:00', Order::STATE_COMPLETE, ['old' => 9]);
        $this->order('2026-06-10 09:00:00', Order::STATE_CANCELED, ['cancelled' => 9]);
        $this->order('2026-06-11 09:00:00', Order::STATE_PROCESSING, ['marked' => 1], ['old' => 50]);
        $this->order('2026-06-10 09:00:00', Order::STATE_PROCESSING, [
            'elsewhere' => 20, 'notVisible' => 20, 'outOfStock' => 20,
        ]);
        $this->reindex();

        $clock = FixedUtcTime::setTo(self::NOW);
        try {
            $chosen = [
                'new' => $this->ids('new', 4),
                'sale' => $this->ids('sale', 4),
                'best' => $this->ids('best', 4),
            ];
            // Each source matches more products than this, so what comes back is the front of its order.
            $cut = [
                'new' => $this->ids('new', 1),
                'sale' => $this->ids('sale', 1),
                'best' => $this->ids('best', 1),
            ];
        } finally {
            $clock->restore();
        }

        self::assertSame(
            [
                'new' => [$this->id('marked'), $this->id('cancelled'), $this->id('old'), $this->id('ended')],
                'sale' => [$this->id('marked'), $this->id('old')],
                'best' => [$this->id('ended'), $this->id('marked')],
            ],
            $chosen
        );
        self::assertSame(
            [
                'new' => [$this->id('marked')],
                'sale' => [$this->id('marked')],
                'best' => [$this->id('ended')],
            ],
            $cut
        );
    }

    #[
        DataFixture(CategoryFixture::class, ['is_anchor' => 0], as: 'landing'),
        DataFixture(CategoryFixture::class, ['parent_id' => '$landing.id$'], as: 'bags'),
        DataFixture(CategoryFixture::class, ['parent_id' => '$landing.id$'], as: 'shoes'),
        DataFixture(CategoryFixture::class, ['parent_id' => '$landing.id$', 'is_active' => false], as: 'off'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$bags.id$', '$shoes.id$']], as: 'both'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$shoes.id$']], as: 'shoe'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$off.id$']], as: 'hidden'),
    ]
    public function testACategoryWhosePageListsOnlyItsOwnProductsOffersThoseOfTheSwitchedOnCategoriesBelowIt(): void
    {
        Objects::get(IndexerRegistry::class)->get('catalog_category_product')
            ->reindexList(array_map($this->id(...), ['landing', 'bags', 'shoes', 'off']));

        self::assertSame([$this->id('shoe'), $this->id('both')], $this->ids('new', 4, 'landing'));
    }

    /**
     * The products a source chooses in a category, no more than the number asked for
     *
     * @param string $source
     * @param int $limit
     * @param string $category The category's fixture
     * @return list<int>
     */
    private function ids(string $source, int $limit, string $category = 'category'): array
    {
        $context = Objects::get(WriteContextFactoryInterface::class)
            ->context(self::STORE_VIEW, 'default', self::WEBSITE, null);

        return Objects::get(ProductSources::class)->get($source)->productIds($context, $this->id($category), $limit);
    }

    /**
     * End the special price of a product yesterday, in the store's date, as the price index reads it
     */
    private function specialPriceEndedYesterday(string $fixture): void
    {
        $yesterday = Objects::get(StoreClocksInterface::class)->forStore(self::STORE_VIEW)->now()
            ->modify('-1 day')->format('Y-m-d 00:00:00');
        $attribute = Objects::get(EavConfig::class)->getAttribute(Product::ENTITY, 'special_to_date');
        $resource = Objects::get(ResourceConnection::class);
        $resource->getConnection()->insertOnDuplicate(
            $resource->getTableName('catalog_product_entity_datetime'),
            [
                'attribute_id' => (int)$attribute->getAttributeId(),
                'store_id' => 0,
                'entity_id' => $this->id($fixture),
                'value' => $yesterday,
            ],
            ['value']
        );
    }

    /**
     * Place an order of the default store view in a state, ordering these products in these quantities
     *
     * The choices, when given, are ordered as parts of the last product ordered, as the choice of a configurable
     * product is.
     *
     * @param array<string, int> $quantities product fixture → quantity ordered
     * @param array<string, int> $choices product fixture → quantity ordered as a part of the last product
     */
    private function order(string $createdAt, string $state, array $quantities, array $choices = []): void
    {
        $resource = Objects::get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $connection->insert($resource->getTableName('sales_order'), [
            'state' => $state,
            'status' => $state,
            'store_id' => self::STORE_VIEW,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
        $orderId = Objects::get(LastInsertedId::class)->of($connection);
        $parentId = null;
        foreach ($quantities as $fixture => $quantity) {
            $parentId = $this->item($orderId, null, $fixture, $quantity, $createdAt);
        }
        foreach ($choices as $fixture => $quantity) {
            $this->item($orderId, $parentId, $fixture, $quantity, $createdAt);
        }
    }

    /**
     * Add an item to an order; its ID
     */
    private function item(int $orderId, ?int $parentId, string $fixture, int $quantity, string $createdAt): int
    {
        $resource = Objects::get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $connection->insert($resource->getTableName('sales_order_item'), [
            'order_id' => $orderId,
            'parent_item_id' => $parentId,
            'store_id' => self::STORE_VIEW,
            'product_id' => $this->id($fixture),
            'product_type' => 'simple',
            'sku' => $fixture,
            'name' => $fixture,
            'qty_ordered' => $quantity,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        return Objects::get(LastInsertedId::class)->of($connection);
    }

    private function reindex(): void
    {
        $products = array_map(
            $this->id(...),
            ['marked', 'ended', 'old', 'cancelled', 'elsewhere', 'notVisible', 'outOfStock']
        );
        $indexers = Objects::get(IndexerRegistry::class);
        $indexers->get('catalog_category_product')->reindexList([$this->id('category'), $this->id('another')]);
        $indexers->get('catalog_product_price')->reindexList($products);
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
