<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Reference;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFact;
use Hryvinskyi\MegaMenu\Model\Reference\CatalogueList;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\LeftOutCategories;
use Hryvinskyi\MegaMenu\Model\Write\Rule\EmptyCategory;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ListedNumber;
use Hryvinskyi\MegaMenu\Model\Write\WriteSession;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CatalogueFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CataloguePagesFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CategoryAvailabilityFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CategoryReaderFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MegaMenuConfigFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReferenceKindsFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StockDisplayFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\CatalogueCategoryInterface;
use PHPUnit\Framework\TestCase;

/**
 * The categories a store view has, listed for a person to choose from: each followed by those below it, at its
 * depth below the store view's root category, switched off or not, named as the store view names it and with the
 * number of products its page lists
 *
 * The catalogue reads the categories level by level, those under one category in the catalogue's order, which is
 * the order each test gives them in. The store view's root category is 2.
 */
class CatalogueListTest extends TestCase
{
    private const STORE = 1;
    private const ROOT = 2;
    private const WOMEN = 10;
    private const BAGS = 11;
    private const TOTES = 12;
    private const MEN = 20;
    private const LAST_SEASON = 13;
    private const OLD_TOTES = 14;

    public function testEachCategoryIsFollowedByThoseBelowItAtItsDepthBelowTheRoot(): void
    {
        $categories = new CategoryReaderFake([
            $this->category(self::WOMEN, self::ROOT, 'Women'),
            $this->category(self::MEN, self::ROOT, 'Men'),
            $this->category(self::BAGS, self::WOMEN, 'Bags'),
            $this->category(self::TOTES, self::BAGS, 'Totes'),
        ], [], [], self::ROOT);

        $listed = $this->listOver($categories)->of(self::STORE)->getCategories();

        self::assertSame(
            [
                [self::WOMEN, self::ROOT, 1],
                [self::BAGS, self::WOMEN, 2],
                [self::TOTES, self::BAGS, 3],
                [self::MEN, self::ROOT, 1],
            ],
            array_map(
                static fn (CatalogueCategoryInterface $category): array => [
                    $category->getId(),
                    $category->getParentId(),
                    $category->getLevel(),
                ],
                $listed
            )
        );
    }

    public function testASwitchedOffCategoryIsListedAndMarkedWithTheCategoriesBelowIt(): void
    {
        $categories = new CategoryReaderFake([
            $this->category(self::WOMEN, self::ROOT, 'Women'),
            $this->category(self::LAST_SEASON, self::WOMEN, 'Last season', false),
            $this->category(self::OLD_TOTES, self::LAST_SEASON, 'Old totes'),
        ], [], [], self::ROOT);

        $listed = $this->listOver($categories)->of(self::STORE)->getCategories();

        self::assertSame(
            [[self::WOMEN, true], [self::LAST_SEASON, false], [self::OLD_TOTES, true]],
            array_map(
                static fn (CatalogueCategoryInterface $category): array => [
                    $category->getId(),
                    $category->isActive(),
                ],
                $listed
            )
        );
    }

    public function testACategoryIsMarkedWhenTheStoreViewNamesItInItsOwnWords(): void
    {
        $categories = new CategoryReaderFake([
            $this->category(self::WOMEN, self::ROOT, 'Damen'),
            $this->category(self::MEN, self::ROOT, 'Men'),
        ], [], [], self::ROOT);
        $categories->ownNamed = [self::WOMEN];

        $listed = $this->listOver($categories)->of(self::STORE)->getCategories();

        self::assertSame(
            [['Damen', true], ['Men', false]],
            array_map(
                static fn (CatalogueCategoryInterface $category): array => [
                    $category->getName(),
                    $category->hasOwnName(),
                ],
                $listed
            )
        );
    }

    public function testACategoryCarriesItsAddressAndTheNumberOfProductsItsPageLists(): void
    {
        $categories = new CategoryReaderFake([$this->category(self::BAGS, self::ROOT, 'Bags')], [], [], self::ROOT);
        $availability = new CategoryAvailabilityFake();
        $availability->set(self::BAGS, 92, 90, true);

        $listed = $this->listOver($categories, $availability, new StockDisplayFake(true))
            ->of(self::STORE)
            ->getCategories();

        self::assertSame(
            [[$this->url(self::BAGS), 90]],
            array_map(
                static fn (CatalogueCategoryInterface $category): array => [
                    $category->getUrl(),
                    $category->getProductCount(),
                ],
                $listed
            )
        );
    }

    private function listOver(
        CategoryReaderFake $categories,
        ?CategoryAvailabilityFake $availability = null,
        ?StockDisplayFake $stock = null
    ): CatalogueList {
        $session = new WriteSession($categories, $availability ?? new CategoryAvailabilityFake());
        $empty = new EmptyCategory($session);

        return new CatalogueList(
            $categories,
            new CataloguePagesFake(),
            $session,
            new ListedNumber($session, $stock ?? new StockDisplayFake()),
            new CatalogueFactoryFake(),
            $empty,
            new LeftOutCategories(new MegaMenuConfigFake(), $empty, $session)
        );
    }

    private function category(int $id, int $parentId, string $name, bool $active = true): CategoryFact
    {
        return new CategoryFact($id, $parentId, $name, $this->url($id), $active, true, '');
    }

    private function url(int $id): string
    {
        return ReferenceKindsFixture::BASE . 'category-' . $id . '.html';
    }
}
