<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Tick;

use Hryvinskyi\MegaMenu\Model\Storage\LastInsertedId;
use Hryvinskyi\MegaMenu\Model\Written\WrittenMenuCodec;
use Hryvinskyi\MegaMenu\Model\Written\WrittenDocumentsInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\ScheduledJobs;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Catalog\Test\Fixture\SelectAttribute as SelectAttributeFixture;
use Magento\Framework\App\Cache\Type\Block;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DataObject;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Model\AbstractModel;
use Magento\Sales\Model\Order;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The nightly refresh works out the figures of every written menu again, and purges only what came out different
 *
 * A products block shows the best seller of a category of two products; an order placed after the menu was written
 * makes the other product the best seller.
 */
#[DbIsolation(true)]
class NightlyRefreshTest extends TestCase
{
    private const STORE_VIEW = 1;
    private const CODE = 'mega-menu-nightly-test';
    private const COUNTED_CODE = 'mega-menu-nightly-counted-test';
    private const COLOUR = 'mm_night_colour';
    private const CACHED_SUBMENUS = 'mega_menu_test_nightly_submenus';

    protected function setUp(): void
    {
        ScheduledJobs::forgetMarks();
    }

    protected function tearDown(): void
    {
        Objects::get(CacheInterface::class)->remove(self::CACHED_SUBMENUS);
    }

    #[
        DataFixture(CategoryFixture::class, as: 'category'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$category.id$']], as: 'first'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$category.id$']], as: 'second'),
    ]
    public function testTheNightWritesTheBestSellersAgainAndPurgesOnlyWhenWhatIsPrintedChanged(): void
    {
        $this->reindex();
        $this->order(['first' => 1]);
        $menu = $this->menu();
        Objects::get(PublishingInterface::class)->publish($menu->getId(), 'admin');
        $before = $this->bestSellers($menu);
        $this->order(['second' => 5]);
        $this->cacheTheSubmenus($menu);

        ScheduledJobs::nightly();
        ScheduledJobs::tick();
        $afterTheOrder = [$this->bestSellers($menu), $this->cachedSubmenus()];
        $this->cacheTheSubmenus($menu);
        ScheduledJobs::nightly();
        ScheduledJobs::tick();

        self::assertSame(
            [[$this->id('first')], [[$this->id('second')], false], 'kept'],
            [$before, $afterTheOrder, $this->cachedSubmenus()]
        );
    }

    /**
     * The figures of a category and the values its products have change in the catalogue with no event the module
     * follows: a product saved is no signal, and the figures are counted in a table of their own. The night works
     * both out again
     */
    #[
        DataFixture(
            SelectAttributeFixture::class,
            ['attribute_code' => self::COLOUR, 'is_filterable' => true],
            as: 'colour'
        ),
        DataFixture(CategoryFixture::class, as: 'parent'),
        DataFixture(CategoryFixture::class, ['parent_id' => '$parent.id$'], as: 'child'),
        DataFixture(
            ProductFixture::class,
            ['category_ids' => ['$child.id$'], self::COLOUR => '$colour.option_1$'],
            as: 'inFirstColour'
        ),
    ]
    public function testTheNightWritesTheProductCountsAndTheValuesOfFilterLinksAgain(): void
    {
        $this->reindexFilters([$this->id('inFirstColour')]);
        $this->figuresOfTheChild(3);
        $menu = $this->countedMenu();
        Objects::get(PublishingInterface::class)->publish($menu->getId(), 'admin');
        $before = $this->countsAndValues($menu);

        $this->figuresOfTheChild(7);
        $another = Objects::get(ProductFixture::class)->apply([
            'category_ids' => [$this->id('child')],
            self::COLOUR => $this->option('colour', 'option_2'),
        ]);
        self::assertInstanceOf(AbstractModel::class, $another);
        $anotherId = $another->getId();
        self::assertIsNumeric($anotherId);
        $this->reindexFilters([$this->id('inFirstColour'), (int)$anotherId]);
        // Nothing of the day is left that could ask for a write: only the night can bring the changes in.
        ScheduledJobs::forgetMarks();

        ScheduledJobs::nightly();
        ScheduledJobs::tick();

        self::assertSame(
            [[[3], ['option_1']], [[7], ['option_1', 'option_2']]],
            [$before, $this->countsAndValues($menu)]
        );
    }

    /**
     * A header menu of the default store view: one item whose panel shows the best seller of the category
     */
    private function menu(): MenuInterface
    {
        $tree = Menus::parser()->parse((string)json_encode(['v' => 1, 'kids' => [[
            'id' => 'i_shop',
            'k' => 'item',
            't' => ['*' => 'Shop'],
            'link' => ['k' => 'none'],
            'sub' => 'mega',
            'kids' => [[
                'id' => 'c_1',
                'k' => 'col',
                'w' => 12,
                'kids' => [[
                    'id' => 'b_best',
                    'k' => 'products',
                    'src' => 'best',
                    'cat' => ['k' => 'cat', 'id' => $this->id('category')],
                    'n' => 1,
                ]],
            ]],
        ]]]));

        return Menus::stored(self::CODE, 'Main menu', [self::STORE_VIEW], $tree);
    }

    /**
     * The products the products block of the written menu shows
     *
     * @return list<int>
     */
    private function bestSellers(MenuInterface $menu): array
    {
        $document = Objects::get(WrittenDocumentsInterface::class)->document($menu->getId(), self::STORE_VIEW);
        self::assertNotNull($document);
        $written = Objects::get(WrittenMenuCodec::class)->decode($document);
        $block = ($written->getEntries()[0] ?? null)?->getSubmenu()?->getColumns()[0]?->getBlocks()[0] ?? null;
        self::assertNotNull($block, 'The written menu has no products block.');
        $ids = $block->getValues()['ids'] ?? [];
        self::assertIsArray($ids);

        return array_map('intval', $ids);
    }

    /**
     * A header menu of the default store view: one item whose panel shows the subcategories of the parent category
     * with the number of products each lists, and a link for each colour its child's products have
     */
    private function countedMenu(): MenuInterface
    {
        $tree = Menus::parser()->parse((string)json_encode(['v' => 1, 'kids' => [[
            'id' => 'i_shop',
            'k' => 'item',
            't' => ['*' => 'Shop'],
            'link' => ['k' => 'none'],
            'sub' => 'mega',
            'kids' => [[
                'id' => 'c_1',
                'k' => 'col',
                'w' => 12,
                'kids' => [
                    [
                        'id' => 'b_cats',
                        'k' => 'cats',
                        'root' => ['k' => 'cat', 'id' => $this->id('parent')],
                        'count' => true,
                    ],
                    [
                        'id' => 'b_colours',
                        'k' => 'filter',
                        'attr' => self::COLOUR,
                        'cat' => ['k' => 'cat', 'id' => $this->id('child')],
                    ],
                ],
            ]],
        ]]]));

        return Menus::stored(self::COUNTED_CODE, 'Counted menu', [self::STORE_VIEW], $tree);
    }

    /**
     * The numbers the written category group shows, and the titles of the written filter links
     *
     * @return array{list<int|null>, list<string>}
     */
    private function countsAndValues(MenuInterface $menu): array
    {
        $document = Objects::get(WrittenDocumentsInterface::class)->document($menu->getId(), self::STORE_VIEW);
        self::assertNotNull($document);
        $written = Objects::get(WrittenMenuCodec::class)->decode($document);
        $blocks = ($written->getEntries()[0] ?? null)?->getSubmenu()?->getColumns()[0]?->getBlocks() ?? [];
        self::assertCount(2, $blocks, 'The written menu has no category group and filter links.');

        return [
            array_map(
                static fn (WrittenEntryInterface $entry): ?int => $entry->getCount(),
                $blocks[0]->getEntries()
            ),
            array_map(
                static fn (WrittenEntryInterface $entry): string => $entry->getTitle(),
                $blocks[1]->getEntries()
            ),
        ];
    }

    /**
     * Say how many products the child category lists, as the availability table holds it
     */
    private function figuresOfTheChild(int $products): void
    {
        $resource = Objects::get(ResourceConnection::class);
        $resource->getConnection()->insertOnDuplicate(
            $resource->getTableName('hryvinskyi_category_availability'),
            [
                'store_id' => self::STORE_VIEW,
                'category_id' => $this->id('child'),
                'listed_count' => $products,
                'in_stock_count' => $products,
                'branch_has_stock' => 1,
            ],
            ['listed_count', 'in_stock_count', 'branch_has_stock']
        );
    }

    /**
     * @param list<int> $productIds
     */
    private function reindexFilters(array $productIds): void
    {
        $indexers = Objects::get(IndexerRegistry::class);
        $indexers->get('catalog_category_product')->reindexList([$this->id('parent'), $this->id('child')]);
        $indexers->get('catalog_product_attribute')->reindexList($productIds);
        $indexers->get('catalog_product_price')->reindexList($productIds);
    }

    private function option(string $attribute, string $label): int
    {
        $object = DataFixtureStorageManager::getStorage()->get($attribute);
        self::assertInstanceOf(DataObject::class, $object);
        $id = $object->getData($label);
        self::assertIsNumeric($id);

        return (int)$id;
    }

    private function cacheTheSubmenus(MenuInterface $menu): void
    {
        Objects::get(CacheInterface::class)->save(
            'kept',
            self::CACHED_SUBMENUS,
            [Objects::get(MenuCacheTagsInterface::class)->ofSubmenus($menu->getId()), Block::CACHE_TAG]
        );
    }

    private function cachedSubmenus(): mixed
    {
        return Objects::get(CacheInterface::class)->load(self::CACHED_SUBMENUS);
    }

    /**
     * Place an order of the default store view, an hour ago, of these products in these quantities
     *
     * @param array<string, int> $quantities product fixture → quantity ordered
     */
    private function order(array $quantities): void
    {
        $resource = Objects::get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $placedAt = gmdate('Y-m-d H:i:s', time() - 3600);
        $connection->insert($resource->getTableName('sales_order'), [
            'state' => Order::STATE_PROCESSING,
            'status' => Order::STATE_PROCESSING,
            'store_id' => self::STORE_VIEW,
            'created_at' => $placedAt,
            'updated_at' => $placedAt,
        ]);
        $orderId = Objects::get(LastInsertedId::class)->of($connection);
        foreach ($quantities as $fixture => $quantity) {
            $connection->insert($resource->getTableName('sales_order_item'), [
                'order_id' => $orderId,
                'store_id' => self::STORE_VIEW,
                'product_id' => $this->id($fixture),
                'product_type' => 'simple',
                'sku' => $fixture,
                'name' => $fixture,
                'qty_ordered' => $quantity,
                'created_at' => $placedAt,
                'updated_at' => $placedAt,
            ]);
        }
    }

    private function reindex(): void
    {
        $indexers = Objects::get(IndexerRegistry::class);
        $indexers->get('catalog_category_product')->reindexList([$this->id('category')]);
        $indexers->get('catalog_product_price')->reindexList([$this->id('first'), $this->id('second')]);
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
