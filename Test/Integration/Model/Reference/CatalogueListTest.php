<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Reference;

use Hryvinskyi\CategoryAvailability\Api\AvailabilityRefreshInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\CatalogueCategoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\CataloguePageInterface;
use Hryvinskyi\MegaMenuApi\Api\Reference\CatalogueListInterface;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\ResourceModel\Category as CategoryResource;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Cms\Model\Page;
use Magento\Cms\Model\ResourceModel\Page as PageResource;
use Magento\Cms\Test\Fixture\Page as PageFixture;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The catalogue list over the real catalogue and CMS tables, through the container's wiring
 *
 * Bags, at the top of the catalogue, holds one product and is called Taschen in a second store view; Closed stands
 * under it, switched off. Two pages are assigned to every store view, one switched on and one off.
 */
#[DbIsolation(true)]
class CatalogueListTest extends TestCase
{
    #[
        DataFixtureBeforeTransaction(StoreFixture::class, as: 'second'),
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-list-bags'], as: 'bags'),
        DataFixture(
            CategoryFixture::class,
            ['parent_id' => '$bags.id$', 'name' => 'Closed', 'is_active' => false],
            as: 'closed'
        ),
        DataFixture(ProductFixture::class, ['category_ids' => ['$bags.id$']], as: 'tote'),
        DataFixture(PageFixture::class, ['identifier' => 'mm-list-open', 'title' => 'Open'], as: 'open'),
        DataFixture(
            PageFixture::class,
            ['identifier' => 'mm-list-shut', 'title' => 'Shut', 'active' => false],
            as: 'shut'
        ),
    ]
    public function testAStoreViewListsItsCategoriesAndPagesInItsOwnWordsSwitchedOffOnesMarked(): void
    {
        $second = $this->id('second');
        $bags = $this->id('bags');
        $closed = $this->id('closed');
        $this->renameInStoreView($bags, $second, 'Taschen', 'mm-list-taschen');
        $this->assignToEveryStoreView($this->id('open'));
        $this->assignToEveryStoreView($this->id('shut'));
        Objects::get(IndexerRegistry::class)->get('catalog_category_product')->reindexList([$bags, $closed]);
        Objects::get(AvailabilityRefreshInterface::class)->refreshAll();

        $catalogue = Objects::get(CatalogueListInterface::class)->of($second);

        $categories = array_values(array_filter(
            $catalogue->getCategories(),
            static fn (CatalogueCategoryInterface $category): bool => in_array($category->getId(), [$bags, $closed], true)
        ));
        self::assertSame(
            [
                [$bags, 1, 'Taschen', true, true, 1],
                [$closed, 2, 'Closed', false, false, 0],
            ],
            array_map(
                static fn (CatalogueCategoryInterface $category): array => [
                    $category->getId(),
                    $category->getLevel(),
                    $category->getName(),
                    $category->hasOwnName(),
                    $category->isActive(),
                    $category->getProductCount(),
                ],
                $categories
            )
        );
        self::assertStringEndsWith('/mm-list-taschen' . $this->suffix(), $categories[0]->getUrl());
        $pages = array_values(array_filter(
            $catalogue->getPages(),
            static fn (CataloguePageInterface $page): bool => str_starts_with($page->getIdentifier(), 'mm-list-')
        ));
        self::assertSame(
            [['mm-list-open', 'Open', true], ['mm-list-shut', 'Shut', false]],
            array_map(
                static fn (CataloguePageInterface $page): array => [
                    $page->getIdentifier(),
                    $page->getTitle(),
                    $page->isActive(),
                ],
                $pages
            )
        );
        self::assertStringEndsWith('/mm-list-open', $pages[0]->getUrl());
    }

    private function renameInStoreView(int $categoryId, int $storeId, string $name, string $urlKey): void
    {
        $category = Objects::get(CategoryRepositoryInterface::class)->get($categoryId, $storeId);
        self::assertInstanceOf(Category::class, $category);
        $category->setStoreId($storeId);
        $category->setName($name);
        $category->setUrlKey($urlKey);
        Objects::get(CategoryResource::class)->save($category);
    }

    private function assignToEveryStoreView(int $pageId): void
    {
        $page = Objects::get(PageRepositoryInterface::class)->getById($pageId);
        self::assertInstanceOf(Page::class, $page);
        $page->setData('store_id', [0]);
        Objects::get(PageResource::class)->save($page);
    }

    private function suffix(): string
    {
        $suffix = Objects::get(ScopeConfigInterface::class)->getValue(
            'catalog/seo/category_url_suffix',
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
