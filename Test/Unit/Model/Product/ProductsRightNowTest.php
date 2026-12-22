<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Product;

use Hryvinskyi\MegaMenu\Model\Product\ProductsRightNow;
use Hryvinskyi\MegaMenu\Model\Product\Source\ProductSources;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CategoryReaderFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ProductGlimpsesFake as G;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ProductSourceFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\RightNowFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduleFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreViewsFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\VersionStoreFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteContextFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Product\ProductGlimpseInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Product\RightNowInterface;
use Hryvinskyi\MegaMenuApi\Api\Product\RightNowRefusal;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;

/**
 * What a products block of a menu's draft would show today: the products its source chooses for the store view,
 * best first, each named as the store view names it
 *
 * Menu 7 has a draft. The source `best` chooses, best first, products 30, 10, 20 and 40 from Bags (11), and product
 * 50 from the store view's root category (2).
 */
class ProductsRightNowTest extends TestCase
{
    private const MENU = 7;
    private const STORE = 3;
    private const ROOT = 2;
    private const BAGS = 11;

    public function testTheSourcesProductsForTheStoreViewAreNamedBestFirstAndNoMoreThanAsked(): void
    {
        $source = $this->source();

        $rightNow = $this->rightNow($source, [10, 20, 30, 40, 50])->of(self::MENU, self::STORE, 'best', self::BAGS, 3);

        self::assertSame(
            [
                [30, G::name(30), G::url(30), G::image(30)],
                [10, G::name(10), G::url(10), G::image(10)],
                [20, G::name(20), G::url(20), G::image(20)],
            ],
            $this->products($rightNow)
        );
        self::assertNull($rightNow->getRefusal());
        self::assertSame([self::STORE], $source->storesAsked);
    }

    public function testAProductTheStoreViewDoesNotHaveIsLeftOut(): void
    {
        $rightNow = $this->rightNow($this->source(), [10, 30, 40])->of(self::MENU, self::STORE, 'best', self::BAGS, 3);

        self::assertSame([30, 10], array_column($this->products($rightNow), 0));
    }

    public function testWithoutACategoryTheProductsComeFromTheWholeCatalogueOfTheStoreView(): void
    {
        $rightNow = $this->rightNow($this->source(), [10, 50])->of(self::MENU, self::STORE, 'best', null, 4);

        self::assertSame([50], array_column($this->products($rightNow), 0));
    }

    public function testASourceNoModuleBringsGivesNoProductsAndSaysWhy(): void
    {
        $rightNow = $this->rightNow($this->source(), [10, 30])->of(self::MENU, self::STORE, 'gone', self::BAGS, 3);

        self::assertSame(
            [[], RightNowRefusal::UnknownSource],
            [$rightNow->getProducts(), $rightNow->getRefusal()]
        );
    }

    public function testAMenuWithoutADraftIsRefused(): void
    {
        $this->expectException(NoSuchEntityException::class);

        $this->rightNow($this->source(), [10])->of(99, self::STORE, 'best', self::BAGS, 3);
    }

    private function source(): ProductSourceFake
    {
        return new ProductSourceFake('best', [self::BAGS => [30, 10, 20, 40], self::ROOT => [50]]);
    }

    /**
     * @param ProductSourceFake $source
     * @param list<int> $inStoreView the products the store view has
     * @return ProductsRightNow
     */
    private function rightNow(ProductSourceFake $source, array $inStoreView): ProductsRightNow
    {
        return new ProductsRightNow(
            new VersionStoreFake([ScheduleFixture::draft(1, self::MENU)]),
            new StoreViewsFake(),
            new WriteContextFactoryFake(),
            new ProductSources([$source]),
            new CategoryReaderFake([], [], [], self::ROOT),
            new G($inStoreView),
            new RightNowFactoryFake()
        );
    }

    /**
     * @param RightNowInterface $rightNow
     * @return list<array{int, string, string, string|null}>
     */
    private function products(RightNowInterface $rightNow): array
    {
        return array_map(
            static fn (ProductGlimpseInterface $product): array => [
                $product->getId(),
                $product->getName(),
                $product->getUrl(),
                $product->getImageUrl(),
            ],
            $rightNow->getProducts()
        );
    }
}
