<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Write;

use Hryvinskyi\MegaMenu\Model\Written\WrittenMenuCodec;
use Hryvinskyi\MegaMenu\Model\Written\WrittenStore;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuManagementInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuWriterInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuProviderInterface;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\ResourceModel\Category as CategoryResource;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Framework\App\Cache\Type\Block;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\Pdo\Mysql;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The written menu of each store view: written when a menu is published or placed, read by a page without asking
 * the catalogue, written on the first request that finds it missing, and the cached copies of what changed purged
 */
#[
    DbIsolation(true),
    DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-written-bags'], as: 'bags'),
]
class WrittenMenuTest extends TestCase
{
    private const DEFAULT_STORE_VIEW = 1;
    private const CODE = 'mega-menu-written-test';
    private const CACHED_BAR = 'mega_menu_test_written_bar';
    private const CACHED_SUBMENUS = 'mega_menu_test_written_submenus';
    private const CACHED_PAGE = 'mega_menu_test_written_page';
    private const SHOW_EMPTY_CATEGORIES = 'hryvinskyi_mega_menu/catalog/empty';

    protected function tearDown(): void
    {
        $cache = Objects::get(CacheInterface::class);
        foreach ([self::CACHED_BAR, self::CACHED_SUBMENUS, self::CACHED_PAGE] as $id) {
            $cache->remove($id);
        }
    }

    #[Config(self::SHOW_EMPTY_CATEGORIES, 'show')]
    public function testAPublishWritesTheMenuWithTheNamesAndAddressesOfItsStoreViewAndPurgesItsBar(): void
    {
        $menu = Menus::stored(
            self::CODE,
            'Main menu',
            [self::DEFAULT_STORE_VIEW],
            $this->tree('Inner', ['bg' => '#f3eee6'])
        );
        $this->cache(self::CACHED_BAR, $this->tags()->ofMenu($menu->getId()));

        $this->publish($menu);

        $written = $this->written($menu->getId(), self::DEFAULT_STORE_VIEW);
        $bags = $written->getEntries()[0] ?? null;
        self::assertSame(
            ['Bags', 'c' . $this->id('bags'), false],
            [$bags?->getTitle(), $bags?->getLink()?->getTarget(), $this->cached(self::CACHED_BAR)]
        );
        self::assertStringContainsString('mm-written-bags', (string)$bags?->getLink()?->getUrl());
        self::assertNotSame('', $written->getHead()->getStylesHash(), 'An own design gives the menu a stylesheet.');
        self::assertSame(
            self::headValues($written->getHead()),
            self::headValues($this->store()->head($menu->getId(), self::DEFAULT_STORE_VIEW)),
            'The head read from its columns is the head the document holds.'
        );
    }

    #[Config(self::SHOW_EMPTY_CATEGORIES, 'show')]
    public function testASecondPublishThatChangesOnlyASubmenuPurgesTheSubmenusAndNotTheBar(): void
    {
        $menu = $this->menu([self::DEFAULT_STORE_VIEW]);
        $this->publish($menu);
        Menus::versionStore()->replaceDraft(
            $menu->getId(),
            Menus::parser()->print($this->tree('Inner, renamed')),
            Menus::design(),
            '2026-12-01 10:00:00',
            'admin',
            Menus::versions()->draftOf($menu->getId())->getRevision() + 1
        );
        $this->cache(self::CACHED_BAR, $this->tags()->ofMenu($menu->getId()));
        $this->cache(self::CACHED_SUBMENUS, $this->tags()->ofSubmenus($menu->getId()));

        $this->publish($menu);

        self::assertSame(
            ['kept', false],
            [$this->cached(self::CACHED_BAR), $this->cached(self::CACHED_SUBMENUS)]
        );
    }

    #[Config(self::SHOW_EMPTY_CATEGORIES, 'show')]
    public function testAStoreViewIsWrittenWithTheLiveDesignUntilTheDraftWithAnotherIsPublished(): void
    {
        $menu = Menus::stored(
            self::CODE,
            'Main menu',
            [self::DEFAULT_STORE_VIEW],
            $this->tree('Inner'),
            Menus::design(['hl' => '#2f5d50'])
        );
        $this->publish($menu);
        Menus::versions()->saveDraft(
            $menu->getId(),
            Menus::content($this->tree('Inner, renamed'), Menus::design(['hl' => '#7a4b1f'])),
            'admin'
        );

        Objects::get(MenuWriterInterface::class)->write($menu->getId(), self::DEFAULT_STORE_VIEW);
        $beforePublishing = $this->written($menu->getId(), self::DEFAULT_STORE_VIEW)->getDesign()->getAccent();
        $this->publish($menu);
        $afterPublishing = $this->written($menu->getId(), self::DEFAULT_STORE_VIEW)->getDesign()->getAccent();

        self::assertSame(['#2f5d50', '#7a4b1f'], [$beforePublishing, $afterPublishing]);
    }

    #[Config(self::SHOW_EMPTY_CATEGORIES, 'show')]
    public function testAHeaderMenuWhoseWrittenMenuIsMissingIsWrittenWhenAPageAsksForItAndShown(): void
    {
        $menu = $this->menu([self::DEFAULT_STORE_VIEW]);
        $this->publish($menu);
        $this->store()->delete($menu->getId(), self::DEFAULT_STORE_VIEW);
        $this->cache(self::CACHED_PAGE, $this->tags()->ofHeader(self::DEFAULT_STORE_VIEW));
        $provider = Objects::create(WrittenMenuProviderInterface::class);

        $head = $provider->headOfHeader(self::DEFAULT_STORE_VIEW);

        self::assertNotNull($head);
        self::assertSame(
            [$menu->getId(), ['Bags'], true, false],
            [
                $head->getMenuId(),
                self::titles($provider->menuOf($head)->getEntries()),
                $this->store()->head($menu->getId(), self::DEFAULT_STORE_VIEW) !== null,
                $this->cached(self::CACHED_PAGE),
            ]
        );
    }

    #[Config(self::SHOW_EMPTY_CATEGORIES, 'show')]
    public function testAMenuIsFoundByItsIdentifierWithoutAWriteOnlyWhereItIsWrittenAlready(): void
    {
        $menu = $this->menu([self::DEFAULT_STORE_VIEW]);
        $this->publish($menu);
        $code = $menu->getCode();
        $whereWritten = Objects::create(WrittenMenuProviderInterface::class)
            ->writtenHeadOfCode($code, self::DEFAULT_STORE_VIEW);
        $this->store()->delete($menu->getId(), self::DEFAULT_STORE_VIEW);
        $provider = Objects::create(WrittenMenuProviderInterface::class);

        $whereNotWritten = $provider->writtenHeadOfCode($code, self::DEFAULT_STORE_VIEW);

        self::assertSame(
            [
                'found where it is written' => $menu->getId(),
                'found where it is not written' => null,
                'written by the lookup' => false,
                'found afterwards by a page, which writes it' => $menu->getId(),
            ],
            [
                'found where it is written' => $whereWritten?->getMenuId(),
                'found where it is not written' => $whereNotWritten,
                'written by the lookup' => $this->store()->head($menu->getId(), self::DEFAULT_STORE_VIEW) !== null,
                'found afterwards by a page, which writes it' =>
                    $provider->headOfCode($code, self::DEFAULT_STORE_VIEW)?->getMenuId(),
            ]
        );
    }

    public function testAPageThatAsksForTheHeadOfItsHeaderTwiceRunsOneQuery(): void
    {
        $this->publish($this->menu([self::DEFAULT_STORE_VIEW]));
        $provider = Objects::create(WrittenMenuProviderInterface::class);
        $connection = Objects::get(ResourceConnection::class)->getConnection();
        self::assertInstanceOf(Mysql::class, $connection);
        $profiler = $connection->getProfiler();
        $profiler->setEnabled(true);
        $profiler->clear();

        try {
            $first = $provider->headOfHeader(self::DEFAULT_STORE_VIEW);
            $second = $provider->headOfHeader(self::DEFAULT_STORE_VIEW);
            $queries = $profiler->getTotalNumQueries();
        } finally {
            $profiler->setEnabled(false);
        }

        self::assertNotNull($first);
        self::assertSame([1, $first->getRevision()], [$queries, $second?->getRevision()]);
    }

    #[Config(self::SHOW_EMPTY_CATEGORIES, 'show')]
    public function testRenamingALiveMenuGivesItsWrittenMenuTheNewNameAndPurgesTheBarAndNotTheSubmenus(): void
    {
        $menu = $this->menu([self::DEFAULT_STORE_VIEW]);
        $this->publish($menu);
        $this->cache(self::CACHED_BAR, $this->tags()->ofMenu($menu->getId()));
        $this->cache(self::CACHED_SUBMENUS, $this->tags()->ofSubmenus($menu->getId()));

        Objects::get(MenuManagementInterface::class)->rename($menu->getId(), 'Top menu', 'admin');

        self::assertSame(
            ['Top menu', false, 'kept'],
            [
                $this->written($menu->getId(), self::DEFAULT_STORE_VIEW)->getName(),
                $this->cached(self::CACHED_BAR),
                $this->cached(self::CACHED_SUBMENUS),
            ]
        );
    }

    #[
        Config(self::SHOW_EMPTY_CATEGORIES, 'show'),
        DataFixtureBeforeTransaction(StoreFixture::class, as: 'second'),
    ]
    public function testPlacingALiveMenuInASecondStoreViewWritesItThereUnderTheNamesOfThatStoreView(): void
    {
        $second = $this->id('second');
        $this->renameInStoreView($this->id('bags'), $second, 'Taschen');
        $menu = $this->menu([self::DEFAULT_STORE_VIEW]);
        $this->publish($menu);

        Objects::get(MenuManagementInterface::class)->place(
            $menu->getId(),
            MenuInterface::PLACE_HEADER,
            [self::DEFAULT_STORE_VIEW, $second],
            'admin'
        );

        self::assertSame(
            ['Bags', 'Taschen'],
            [
                self::titles($this->written($menu->getId(), self::DEFAULT_STORE_VIEW)->getEntries())[0] ?? null,
                self::titles($this->written($menu->getId(), $second)->getEntries())[0] ?? null,
            ]
        );
    }

    #[Config(self::SHOW_EMPTY_CATEGORIES, 'show')]
    public function testWritingEveryMenuWritesAgainEachWrittenMenuAndTheHeaderMenusThatHaveNone(): void
    {
        $menu = $this->menu([self::DEFAULT_STORE_VIEW]);
        $this->publish($menu);
        $placedByHand = Menus::creation()->insert(
            self::CODE . '-by-hand',
            'Placed by hand',
            MenuInterface::PLACE_MANUAL,
            [self::DEFAULT_STORE_VIEW],
            Menus::design(),
            $this->tree('Other inner'),
            'admin'
        );
        $published = Objects::get(PublishingInterface::class)->publish($placedByHand, 'admin');
        Menus::versionStore()->insertRegular(
            $placedByHand,
            2,
            Menus::parser()->print($this->tree('Other inner, renamed')),
            Menus::design(),
            (string)$published->getLiveFrom(),
            (string)$published->getLiveFrom(),
            'admin',
            ''
        );
        $this->store()->delete($menu->getId(), self::DEFAULT_STORE_VIEW);

        $changed = Objects::get(MenuWriterInterface::class)->writeAll();

        self::assertSame(
            [2, true, ['Other inner, renamed']],
            [
                $changed,
                $this->store()->head($menu->getId(), self::DEFAULT_STORE_VIEW) !== null,
                self::titles(
                    ($this->written($placedByHand, self::DEFAULT_STORE_VIEW)->getEntries()[0] ?? null)
                        ?->getSubmenu()?->getEntries() ?? []
                ),
            ]
        );
    }

    /**
     * A header menu of these store views whose draft is an item linking to Bags with a dropdown of one item
     *
     * @param list<int> $storeIds
     */
    private function menu(array $storeIds): MenuInterface
    {
        return Menus::stored(self::CODE, 'Main menu', $storeIds, $this->tree('Inner'));
    }

    /**
     * @param array<string, mixed> $innerDesign the own design of the item inside the dropdown; none when empty
     */
    private function tree(string $innerTitle, array $innerDesign = []): TreeInterface
    {
        $inner = ['id' => 'i_inner', 'k' => 'item', 't' => ['*' => $innerTitle], 'link' => ['k' => 'none']];

        return Menus::parser()->parse((string)json_encode(['v' => 1, 'kids' => [[
            'id' => 'i_bags',
            'k' => 'item',
            'link' => ['k' => 'cat', 'id' => $this->id('bags')],
            'sub' => 'drop',
            'kids' => [$inner + ($innerDesign === [] ? [] : ['ds' => $innerDesign])],
        ]]]));
    }

    private function publish(MenuInterface $menu): void
    {
        Objects::get(PublishingInterface::class)->publish($menu->getId(), 'admin');
    }

    private function written(int $menuId, int $storeId): WrittenMenuInterface
    {
        $document = $this->store()->document($menuId, $storeId);
        self::assertNotNull($document, sprintf('No written menu of menu %d for store view %d.', $menuId, $storeId));

        return Objects::get(WrittenMenuCodec::class)->decode($document);
    }

    private function store(): WrittenStore
    {
        return Objects::get(WrittenStore::class);
    }

    private function tags(): MenuCacheTagsInterface
    {
        return Objects::get(MenuCacheTagsInterface::class);
    }

    private function cache(string $id, string $tag): void
    {
        Objects::get(CacheInterface::class)->save('kept', $id, [$tag, Block::CACHE_TAG]);
    }

    /**
     * What the cache holds under an id: the text saved, or false once it was purged
     */
    private function cached(string $id): mixed
    {
        return Objects::get(CacheInterface::class)->load($id);
    }

    /**
     * @return array<string, mixed>
     */
    private static function headValues(?WrittenHeadInterface $head): array
    {
        self::assertNotNull($head);

        return [
            'menu' => $head->getMenuId(),
            'store' => $head->getStoreId(),
            'code' => $head->getCode(),
            'revision' => $head->getRevision(),
            'bar' => $head->getBarHash(),
            'submenus hash' => $head->getSubmenusHash(),
            'rules' => $head->getRules(),
            'page rules' => $head->hasPageRules(),
            'has submenus' => $head->hasSubmenus(),
            'block kinds' => $head->getBlockKinds(),
            'cache tags' => $head->getCacheTags(),
            'pictures' => $head->getPictures(),
            'submenus' => $head->getSubmenus(),
            'styles' => $head->getStylesHash(),
        ];
    }

    /**
     * @param list<WrittenEntryInterface> $entries
     * @return list<string>
     */
    private static function titles(array $entries): array
    {
        return array_map(static fn (WrittenEntryInterface $entry): string => $entry->getTitle(), $entries);
    }

    private function renameInStoreView(int $categoryId, int $storeId, string $name): void
    {
        $category = Objects::get(CategoryRepositoryInterface::class)->get($categoryId, $storeId);
        self::assertInstanceOf(Category::class, $category);
        $category->setStoreId($storeId);
        $category->setName($name);
        Objects::get(CategoryResource::class)->save($category);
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
