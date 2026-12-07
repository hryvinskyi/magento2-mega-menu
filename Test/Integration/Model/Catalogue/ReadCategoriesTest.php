<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Catalogue;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryPathsInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\ShownCategoriesInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\ResourceModel\Category as CategoryResource;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * Categories read from the real catalogue, as each store view shows them
 */
#[DbIsolation(true)]
class ReadCategoriesTest extends TestCase
{
    private const DEFAULT_STORE_VIEW = 1;

    #[
        DataFixtureBeforeTransaction(StoreFixture::class, as: 'second'),
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-bags'], as: 'bags'),
    ]
    public function testACategoryIsReadUnderTheNameAndAtTheAddressOfEachStoreView(): void
    {
        $bags = $this->id('bags');
        $this->renameInStoreView($bags, $this->id('second'), 'Taschen', 'mm-taschen');

        $renamed = $this->shown()->get($this->id('second'), $bags);
        $elsewhere = $this->shown()->get(self::DEFAULT_STORE_VIEW, $bags);

        self::assertNotNull($renamed);
        self::assertNotNull($elsewhere);
        self::assertSame(
            ['renamed' => 'Taschen', 'elsewhere' => 'Bags'],
            ['renamed' => $renamed->getName(), 'elsewhere' => $elsewhere->getName()]
        );
        self::assertStringEndsWith('/mm-taschen' . $this->suffix(), $renamed->getUrl());
        self::assertStringEndsWith('/mm-bags' . $this->suffix(), $elsewhere->getUrl());
    }

    #[
        DataFixture(CategoryFixture::class, ['name' => 'Parent'], as: 'parent'),
        DataFixture(CategoryFixture::class, ['parent_id' => '$parent.id$', 'position' => 2], as: 'second'),
        DataFixture(CategoryFixture::class, ['parent_id' => '$parent.id$', 'position' => 1], as: 'first'),
        DataFixture(
            CategoryFixture::class,
            ['parent_id' => '$parent.id$', 'position' => 3, 'is_active' => false],
            as: 'inactive'
        ),
        DataFixture(
            CategoryFixture::class,
            ['parent_id' => '$parent.id$', 'position' => 4, 'include_in_menu' => false],
            as: 'notInMenu'
        ),
        DataFixture(CategoryFixture::class, ['parent_id' => '$first.id$'], as: 'grandchild'),
        DataFixture(CategoryFixture::class, ['parent_id' => '$grandchild.id$'], as: 'thirdLevel'),
    ]
    public function testBelowACategoryAreItsActiveCategoriesOfTwoLevelsInTheCataloguesOrder(): void
    {
        $below = $this->shown()->below(self::DEFAULT_STORE_VIEW, $this->id('parent'), 2);

        self::assertSame(
            [
                $this->id('parent') => [
                    [$this->id('first'), true],
                    [$this->id('second'), true],
                    [$this->id('notInMenu'), false],
                ],
                $this->id('first') => [[$this->id('grandchild'), true]],
            ],
            array_map(
                static fn (array $children): array => array_map(
                    static fn (CategoryFactInterface $category): array => [$category->getId(), $category->isInMenu()],
                    $children
                ),
                $below
            )
        );
    }

    #[
        DataFixture(CategoryFixture::class, ['parent_id' => 1, 'name' => 'Other root'], as: 'otherRoot'),
        DataFixture(CategoryFixture::class, ['parent_id' => '$otherRoot.id$'], as: 'ofOtherRoot'),
        DataFixture(CategoryFixture::class, as: 'ofThisRoot'),
    ]
    public function testACategoryOfAnotherRootIsNotFoundInAStoreViewOfTheFirst(): void
    {
        self::assertNull($this->shown()->get(self::DEFAULT_STORE_VIEW, $this->id('ofOtherRoot')));
        self::assertSame(
            $this->id('ofThisRoot'),
            $this->shown()->get(self::DEFAULT_STORE_VIEW, $this->id('ofThisRoot'))?->getId()
        );
    }

    #[
        DataFixture(CategoryFixture::class, ['parent_id' => 1, 'name' => 'Other root'], as: 'otherRoot'),
        DataFixture(
            CategoryFixture::class,
            ['parent_id' => '$otherRoot.id$', 'url_key' => 'mm-coats-elsewhere'],
            as: 'coatsOfOtherRoot'
        ),
        DataFixture(CategoryFixture::class, ['url_key' => 'mm-coats'], as: 'coats'),
        DataFixture(CategoryFixture::class, ['parent_id' => '$coats.id$', 'url_key' => 'mm-wool'], as: 'wool'),
        DataFixture(CategoryFixture::class, ['parent_id' => '$wool.id$', 'url_key' => 'mm-long'], as: 'long'),
    ]
    public function testAPathOfUrlKeysNamesTheSameCategoryAsItsIdAndItsAddressCarriesTheSuffix(): void
    {
        $this->giveUrlKeyWithoutAddresses($this->id('coatsOfOtherRoot'), 'mm-coats');
        $long = $this->id('long');

        $path = $this->paths()->pathOf($long);

        self::assertSame('mm-coats/mm-wool/mm-long', $path);
        self::assertSame($long, $this->paths()->idOfPath($path));
        self::assertSame('/mm-coats/mm-wool/mm-long' . $this->suffix(), $this->paths()->addressOf($long));
        self::assertSame($this->id('coats'), $this->paths()->idOfPath('mm-coats'));
    }

    private function shown(): ShownCategoriesInterface
    {
        return Objects::get(ShownCategoriesInterface::class);
    }

    private function paths(): CategoryPathsInterface
    {
        return Objects::get(CategoryPathsInterface::class);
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

    /**
     * The same URL key under two roots: the platform refuses it when it writes the addresses of both
     */
    private function giveUrlKeyWithoutAddresses(int $categoryId, string $urlKey): void
    {
        $category = Objects::get(CategoryRepositoryInterface::class)->get($categoryId, 0);
        self::assertInstanceOf(Category::class, $category);
        $category->setUrlKey($urlKey);
        Objects::get(CategoryResource::class)->saveAttribute($category, 'url_key');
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
