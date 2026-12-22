<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Reference;

use Hryvinskyi\CategoryAvailability\Api\CategoryAvailabilityInterface;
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
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StockDisplayFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\CatalogueCategoryEligibilityInterface;
use PHPUnit\Framework\TestCase;

class CatalogueEligibilityTest extends TestCase
{
    public function testTabsFollowActiveBranchStockWhileGroupsRespectTheShopsMenuPreference(): void
    {
        $config = new MegaMenuConfigFake();
        $catalogue = $this->catalogue($this->availability(), $config);
        $rows = [];
        foreach ($catalogue->of(3)->getCategories() as $category) {
            self::assertInstanceOf(CatalogueCategoryEligibilityInterface::class, $category);
            $rows[$category->getId()] = [
                $category->getProductCount(),
                $category->isTabEligible(),
                $category->isIncluded(),
            ];
        }
        self::assertSame([10 => [0, true, false], 11 => [4, false, true], 12 => [1, false, true]], $rows);

        $config->respectsIncludeInMenu = false;
        $landing = $catalogue->of(3)->getCategories()[0];
        self::assertInstanceOf(CatalogueCategoryEligibilityInterface::class, $landing);
        self::assertTrue($landing->isIncluded());
    }

    public function testOneStoreBatchSuppliesCountsEvenForSwitchedOffCategories(): void
    {
        $figures = $this->createMock(CategoryAvailabilityInterface::class);
        $figures->expects(self::never())->method('forCategory');
        $figures->expects(self::once())->method('forCategories')->with(3, self::anything())
            ->willReturnCallback($this->availability()->forCategories(...));

        $categories = $this->catalogue($figures, new MegaMenuConfigFake())->of(3)->getCategories();

        self::assertSame(1, $categories[2]->getProductCount());
    }

    private function availability(): CategoryAvailabilityFake
    {
        $availability = new CategoryAvailabilityFake();
        $availability->set(10, 0, 0, true);
        $availability->set(11, 4, 0, false);
        $availability->set(12, 1, 1, true);

        return $availability;
    }

    private function catalogue(CategoryAvailabilityInterface $availability, MegaMenuConfigFake $config): CatalogueList
    {
        $categories = new CategoryReaderFake([
            new CategoryFact(10, 2, 'Landing', '', true, false, ''),
            new CategoryFact(11, 2, 'Sold out', '', true, true, ''),
            new CategoryFact(12, 2, 'Closed', '', false, true, ''),
        ]);
        $session = new WriteSession($categories, $availability);
        $empty = new EmptyCategory($session);

        return new CatalogueList(
            $categories,
            new CataloguePagesFake(),
            $session,
            new ListedNumber($session, new StockDisplayFake(false)),
            new CatalogueFactoryFake(),
            $empty,
            new LeftOutCategories($config, $empty, $session)
        );
    }
}
