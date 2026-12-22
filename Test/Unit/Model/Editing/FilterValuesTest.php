<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Editing;

use Hryvinskyi\MegaMenu\Model\Catalogue\AttributeValueFact;
use Hryvinskyi\MegaMenu\Model\Catalogue\AttributeValuesReaderInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\ShownCategoriesInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StockDisplayInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewPresenceInterface;
use Hryvinskyi\MegaMenu\Model\Editing\FilterValues;
use PHPUnit\Framework\TestCase;

class FilterValuesTest extends TestCase
{
    public function testTheStoreAndStockSettingSelectOnlyTheValuesOfAnActiveCategoryInThatView(): void
    {
        $stores = $this->createStub(StoreViewPresenceInterface::class);
        $stores->method('exists')->willReturnCallback(static fn (int $id): bool => $id === 3);
        $active = $this->createStub(CategoryFactInterface::class);
        $active->method('isActive')->willReturn(true);
        $inactive = $this->createStub(CategoryFactInterface::class);
        $inactive->method('isActive')->willReturn(false);
        $categories = $this->createStub(ShownCategoriesInterface::class);
        $categories->method('get')->willReturnCallback(
            static fn (int $store, int $id): ?CategoryFactInterface => [12 => $active, 13 => $inactive][$id] ?? null
        );
        $red = new AttributeValueFact(5, 'Rot', 2, '');
        $blue = new AttributeValueFact(6, 'Blau', 1, '');
        $reader = $this->createStub(AttributeValuesReaderInterface::class);
        $reader->method('valuesIn')->willReturnCallback(
            static fn (int $store, int $category, string $code, bool $stock): array =>
                [$store, $category, $code] === [3, 12, 'color'] && $stock ? [$red] : [$red, $blue]
        );
        $stock = $this->createStub(StockDisplayInterface::class);
        $stock->method('hidesOutOfStock')->willReturn(true);
        $filters = new FilterValues($stores, $categories, $reader, $stock);

        self::assertSame([$red], $filters->of(3, 12, 'color'));
        self::assertSame([], $filters->of(3, 13, 'color'), 'switched off');
        self::assertSame([], $filters->of(3, 14, 'color'), 'outside the store tree');
        self::assertSame([], $filters->of(0, 12, 'color'), 'admin scope');
        $showAll = $this->createStub(StockDisplayInterface::class);
        $showAll->method('hidesOutOfStock')->willReturn(false);
        $all = new FilterValues($stores, $categories, $reader, $showAll);
        self::assertSame([$red, $blue], $all->of(3, 12, 'color'));
    }
}
