<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Tick;

use Hryvinskyi\CategoryAvailability\Api\AvailabilityRefreshInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuDeletionInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenMenuCodec;
use Hryvinskyi\MegaMenu\Model\Written\WrittenDocumentsInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\ScheduledJobs;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\ResourceModel\Category as CategoryResource;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\App\Cache\Type\Block;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DataObject;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Registry;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The written menu follows changes of the catalogue made the way the shop makes them, without a publish: within two
 * runs of the scheduled jobs, or at once and with no job run after a person's save in the admin; a change the menu
 * does not print leaves it, and the cached pages, as they were
 *
 * The saves commit, so that the indexers and the platform's signals run after them as they do in the shop; every
 * test removes the menus, the marks and the figures it left.
 */
#[DbIsolation(false)]
class FollowingTheCatalogueTest extends TestCase
{
    private const STORE_VIEW = 1;
    private const CODE = 'mega-menu-catalogue-test';
    private const CACHED_BAR = 'mega_menu_test_catalogue_bar';
    private const AVAILABILITY_TABLES = [
        'hryvinskyi_category_availability',
        'hryvinskyi_category_availability_pending',
    ];

    /**
     * @var list<int>
     */
    private array $menuIds = [];

    /**
     * @var list<array{CategoryFixture|ProductFixture, DataObject}>
     */
    private array $applied = [];

    protected function setUp(): void
    {
        $this->forgetWhatOtherTestsLeft();
    }

    protected function tearDown(): void
    {
        foreach ($this->menuIds as $menuId) {
            Objects::get(MenuDeletionInterface::class)->delete($menuId);
        }
        $registry = Objects::get(Registry::class);
        $registry->register('isSecureArea', true, true);
        try {
            foreach (array_reverse($this->applied) as [$fixture, $data]) {
                $fixture->revert($data);
            }
        } finally {
            $registry->unregister('isSecureArea');
        }
        $this->forgetWhatOtherTestsLeft();
        Objects::get(CacheInterface::class)->remove(self::CACHED_BAR);
    }

    #[
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-tick-bags%uniqid%'], as: 'bags'),
        DataFixture(
            CategoryFixture::class,
            [
                'name' => 'Backpacks',
                'parent_id' => '$bags.id$',
                'position' => 1,
                'url_key' => 'mm-tick-backpacks%uniqid%',
            ],
            as: 'backpacks'
        ),
        DataFixture(
            CategoryFixture::class,
            ['name' => 'Totes', 'parent_id' => '$bags.id$', 'position' => 2, 'url_key' => 'mm-tick-totes%uniqid%'],
            as: 'totes'
        ),
        DataFixture(ProductFixture::class, ['category_ids' => ['$backpacks.id$']]),
        DataFixture(ProductFixture::class, ['category_ids' => ['$totes.id$']]),
    ]
    public function testASubcategoryAddedWithAProductInStockIsListedInItsPlaceWithoutAPublish(): void
    {
        $this->countEverything('bags', 'backpacks', 'totes');
        $menu = $this->publishedGroupOver('bags');
        $before = $this->titles($menu);

        $clutches = $this->apply(CategoryFixture::class, [
            'name' => 'Clutches',
            'parent_id' => $this->id('bags'),
            'position' => 3,
            'url_key' => 'mm-tick-clutches%uniqid%',
        ]);
        $this->apply(ProductFixture::class, ['category_ids' => [self::idOf($clutches)]]);
        $moved = Objects::get(CategoryRepositoryInterface::class)->get(self::idOf($clutches), 0);
        self::assertInstanceOf(Category::class, $moved);
        $moved->move($this->id('bags'), $this->id('backpacks'));
        ScheduledJobs::twoRuns();

        self::assertSame(
            [['Backpacks', 'Totes'], ['Backpacks', 'Clutches', 'Totes']],
            [$before, $this->titles($menu)]
        );
    }

    #[
        Config('hryvinskyi_mega_menu/catalog/empty', 'show'),
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-tick-shown%uniqid%'], as: 'bags'),
        DataFixture(
            CategoryFixture::class,
            ['name' => 'Gift cards', 'url_key' => 'mm-tick-not-shown%uniqid%'],
            as: 'notShown'
        ),
    ]
    public function testARenamedCategoryIsPrintedUnderItsNewNameAndASaveThatChangesNothingPrintedPurgesNothing(): void
    {
        $menu = Menus::stored(self::CODE, 'Main menu', [self::STORE_VIEW], Menus::parser()->parse((string)json_encode([
            'v' => 1,
            'kids' => [['id' => 'i_bags', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => $this->id('bags')]]],
        ])));
        $this->menuIds[] = $menu->getId();
        Objects::get(PublishingInterface::class)->publish($menu->getId(), 'admin');

        $this->cacheTheBar($menu);
        $this->saveCategory('notShown', ['name' => 'Gift vouchers']);
        ScheduledJobs::twoRuns();
        $afterACategoryNotShown = $this->cachedBar();
        $this->saveCategory('bags', ['meta_description' => 'Bags of every size']);
        ScheduledJobs::twoRuns();
        $afterNothingPrinted = $this->cachedBar();
        $this->saveCategory('bags', ['name' => 'Handbags']);
        ScheduledJobs::twoRuns();

        self::assertSame(
            ['kept', 'kept', ['Handbags'], false],
            [$afterACategoryNotShown, $afterNothingPrinted, $this->titles($menu), $this->cachedBar()]
        );
    }

    #[
        DataFixture(
            CategoryFixture::class,
            ['name' => 'Bags', 'is_anchor' => 1, 'url_key' => 'mm-tick-stock-bags%uniqid%'],
            as: 'bags'
        ),
        DataFixture(
            CategoryFixture::class,
            ['name' => 'Clutches', 'parent_id' => '$bags.id$', 'url_key' => 'mm-tick-stock-clutches%uniqid%'],
            as: 'clutches'
        ),
        DataFixture(
            CategoryFixture::class,
            ['name' => 'Totes', 'parent_id' => '$bags.id$', 'url_key' => 'mm-tick-stock-totes%uniqid%'],
            as: 'totes'
        ),
        DataFixture(
            ProductFixture::class,
            [
                'category_ids' => ['$clutches.id$'],
                'extension_attributes' => ['stock_item' => ['qty' => 0, 'is_in_stock' => false]],
            ],
            as: 'clutch'
        ),
        DataFixture(ProductFixture::class, ['category_ids' => ['$totes.id$']], as: 'tote'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$totes.id$']], as: 'secondTote'),
    ]
    public function testACategoryBackInStockIsListedAndPurgedAndAStockChangeThatLeavesItStockedChangesNothing(): void
    {
        $this->countEverything('bags', 'clutches', 'totes');
        $menu = $this->publishedGroupOver('bags');
        $before = $this->titles($menu);
        $this->cacheTheBar($menu);
        $this->writtenLongAgo($menu);

        $this->saveStock('secondTote', false);
        ScheduledJobs::availability();
        ScheduledJobs::availability();
        $marksAfterTheStockChange = ScheduledJobs::marks();
        ScheduledJobs::twoRuns();
        $afterAStockChangeThatLeftTotesStocked = [$this->writtenAt($menu), $this->cachedBar()];
        $this->saveStock('clutch', true);
        ScheduledJobs::twoRuns();

        self::assertSame(
            [['Totes'], [], ['2000-01-01 00:00:00', 'kept'], ['Clutches', 'Totes'], false],
            [
                $before,
                $marksAfterTheStockChange,
                $afterAStockChangeThatLeftTotesStocked,
                $this->titles($menu),
                $this->cachedBar(),
            ]
        );
    }

    #[
        DataFixture(
            CategoryFixture::class,
            ['name' => 'Bags', 'is_anchor' => 1, 'url_key' => 'mm-now-bags%uniqid%'],
            as: 'bags'
        ),
        DataFixture(
            CategoryFixture::class,
            ['name' => 'Clutches', 'parent_id' => '$bags.id$', 'position' => 1, 'url_key' => 'mm-now-clutches%uniqid%'],
            as: 'clutches'
        ),
        DataFixture(
            CategoryFixture::class,
            ['name' => 'Totes', 'parent_id' => '$bags.id$', 'position' => 2, 'url_key' => 'mm-now-totes%uniqid%'],
            as: 'totes'
        ),
        DataFixture(ProductFixture::class, ['category_ids' => ['$clutches.id$']], as: 'clutch'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$totes.id$']], as: 'tote'),
    ]
    public function testAProductAnAdminTakesOutOfStockTakesItsCategoryOffTheMenuWithNoJobRunAndWithOneWrite(): void
    {
        $this->countEverything('bags', 'clutches', 'totes');
        $menu = $this->publishedGroupOver('bags');
        $before = $this->titles($menu);
        $this->cacheTheBar($menu);

        $this->saveStock('clutch', false);
        ScheduledJobs::afterAnAdminSave();
        $after = [$this->titles($menu), $this->cachedBar(), ScheduledJobs::marks()];
        $this->writtenLongAgo($menu);
        ScheduledJobs::afterAnAdminSave();
        ScheduledJobs::twoRuns();

        self::assertSame(
            [
                'before' => ['Clutches', 'Totes'],
                'after' => [['Totes'], false, []],
                'written again with nothing changed' => false,
            ],
            [
                'before' => $before,
                'after' => $after,
                'written again with nothing changed' => $this->writtenAt($menu) !== '2000-01-01 00:00:00',
            ]
        );
    }

    #[
        DataFixture(CategoryFixture::class, ['url_key' => 'mm-tick-first%uniqid%'], as: 'first'),
        DataFixture(CategoryFixture::class, ['url_key' => 'mm-tick-second%uniqid%'], as: 'second'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$first.id$']], as: 'product'),
    ]
    public function testAProductSavedIntoAnotherCategoryMarksNothingWhereASaveOfTheCategoryDoes(): void
    {
        $this->countEverything('first', 'second');

        $repository = Objects::get(ProductRepositoryInterface::class);
        $product = $repository->get($this->sku('product'), true, null, true);
        $product->getExtensionAttributes()?->setCategoryLinks([]);
        self::assertInstanceOf(AbstractModel::class, $product);
        $product->setData('category_ids', [$this->id('first'), $this->id('second')]);
        self::assertInstanceOf(ProductInterface::class, $product);
        $repository->save($product);
        $afterTheProduct = array_key_exists('catalogue', ScheduledJobs::marks());
        $this->saveCategory('second', ['meta_description' => 'Saved']);

        self::assertSame(
            [false, true],
            [$afterTheProduct, array_key_exists('catalogue', ScheduledJobs::marks())]
        );
    }

    /**
     * Count the categories, as the availability job does once the categories are indexed
     */
    private function countEverything(string ...$categories): void
    {
        Objects::get(IndexerRegistry::class)->get('catalog_category_product')->reindexList(
            array_map($this->id(...), $categories)
        );
        Objects::get(AvailabilityRefreshInterface::class)->refreshAll();
        ScheduledJobs::forgetMarks();
    }

    /**
     * A published header menu of the default store view whose bar is the subcategories of a category, those
     * without a product in stock left out, each with its number of products
     */
    private function publishedGroupOver(string $category): MenuInterface
    {
        $menu = Menus::stored(self::CODE, 'Main menu', [self::STORE_VIEW], Menus::parser()->parse((string)json_encode([
            'v' => 1,
            'kids' => [[
                'id' => 'g_bags',
                'k' => 'cats',
                'root' => ['k' => 'cat', 'id' => $this->id($category)],
                'sort' => 'pos',
                'hideEmpty' => true,
                'count' => true,
            ]],
        ])));
        $this->menuIds[] = $menu->getId();
        Objects::get(PublishingInterface::class)->publish($menu->getId(), 'admin');

        return $menu;
    }

    /**
     * @return list<string>
     */
    private function titles(MenuInterface $menu): array
    {
        $document = Objects::get(WrittenDocumentsInterface::class)->document($menu->getId(), self::STORE_VIEW);
        self::assertNotNull($document);

        return array_map(
            static fn (WrittenEntryInterface $entry): string => $entry->getTitle(),
            Objects::get(WrittenMenuCodec::class)->decode($document)->getEntries()
        );
    }

    /**
     * Save a category's own values as an admin does, in the default scope
     *
     * @param array<string, string> $values
     */
    private function saveCategory(string $fixture, array $values): void
    {
        $category = Objects::get(CategoryRepositoryInterface::class)->get($this->id($fixture), 0);
        self::assertInstanceOf(Category::class, $category);
        $category->setStoreId(0);
        $category->addData($values);
        Objects::get(CategoryResource::class)->save($category);
    }

    /**
     * Save a product in or out of stock the way the admin's product form does: with its stock data
     */
    private function saveStock(string $fixture, bool $inStock): void
    {
        $repository = Objects::get(ProductRepositoryInterface::class);
        $product = $repository->get($this->sku($fixture), true, null, true);
        self::assertInstanceOf(AbstractModel::class, $product);
        $product->setData('stock_data', ['qty' => $inStock ? 10 : 0, 'is_in_stock' => $inStock ? 1 : 0]);
        self::assertInstanceOf(ProductInterface::class, $product);
        $repository->save($product);
    }

    /**
     * Date the written menu back, so that a write after it shows
     */
    private function writtenLongAgo(MenuInterface $menu): void
    {
        $resource = Objects::get(ResourceConnection::class);
        $resource->getConnection()->update(
            $resource->getTableName('hryvinskyi_mega_menu_written'),
            ['written_at' => '2000-01-01 00:00:00'],
            ['menu_id = ?' => $menu->getId(), 'store_id = ?' => self::STORE_VIEW]
        );
    }

    private function writtenAt(MenuInterface $menu): string
    {
        $resource = Objects::get(ResourceConnection::class);
        $connection = $resource->getConnection();

        return (string)$connection->fetchOne(
            $connection->select()
                ->from($resource->getTableName('hryvinskyi_mega_menu_written'), ['written_at'])
                ->where('menu_id = ?', $menu->getId())
                ->where('store_id = ?', self::STORE_VIEW)
        );
    }

    private function cacheTheBar(MenuInterface $menu): void
    {
        Objects::get(CacheInterface::class)->save(
            'kept',
            self::CACHED_BAR,
            [Objects::get(MenuCacheTagsInterface::class)->ofMenu($menu->getId()), Block::CACHE_TAG]
        );
    }

    private function cachedBar(): mixed
    {
        return Objects::get(CacheInterface::class)->load(self::CACHED_BAR);
    }

    /**
     * Create a category or a product during the test, as a shop does; it is removed when the test ends
     *
     * @param class-string<CategoryFixture|ProductFixture> $type
     * @param array<string, mixed> $data
     */
    private function apply(string $type, array $data): AbstractModel
    {
        $fixture = Objects::get($type);
        $created = $fixture->apply($data);
        self::assertInstanceOf(AbstractModel::class, $created);
        $this->applied[] = [$fixture, $created];

        return $created;
    }

    private function forgetWhatOtherTestsLeft(): void
    {
        ScheduledJobs::forgetMarks();
        $resource = Objects::get(ResourceConnection::class);
        foreach (self::AVAILABILITY_TABLES as $table) {
            $resource->getConnection()->delete($resource->getTableName($table));
        }
    }

    private function sku(string $fixture): string
    {
        $product = DataFixtureStorageManager::getStorage()->get($fixture);
        self::assertInstanceOf(ProductInterface::class, $product);

        return (string)$product->getSku();
    }

    private function id(string $fixture): int
    {
        $object = DataFixtureStorageManager::getStorage()->get($fixture);
        self::assertInstanceOf(AbstractModel::class, $object);

        return self::idOf($object);
    }

    private static function idOf(AbstractModel $object): int
    {
        $id = $object->getId();
        self::assertIsNumeric($id);

        return (int)$id;
    }
}
