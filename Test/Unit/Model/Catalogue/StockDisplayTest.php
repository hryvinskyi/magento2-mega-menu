<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Catalogue;

use Hryvinskyi\MegaMenu\Model\Catalogue\Adapter\StockDisplay;
use Magento\CatalogInventory\Api\StockConfigurationInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The shop keeps out-of-stock products off its category pages exactly when it does not display them
 */
class StockDisplayTest extends TestCase
{
    /**
     * @return array<string, array{bool, bool}>
     */
    public static function settings(): array
    {
        return [
            'out-of-stock products displayed' => [true, false],
            'out-of-stock products not displayed' => [false, true],
        ];
    }

    #[DataProvider('settings')]
    public function testTheShopHidesOutOfStockProductsWhenItDoesNotDisplayThem(bool $displayed, bool $hides): void
    {
        $configuration = $this->createStub(StockConfigurationInterface::class);
        $configuration->method('isShowOutOfStock')->willReturn($displayed);

        self::assertSame($hides, (new StockDisplay($configuration))->hidesOutOfStock());
    }
}
