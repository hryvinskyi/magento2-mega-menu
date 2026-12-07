<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Write;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\FactFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\CategoryOrders;
use Hryvinskyi\MegaMenu\Model\Write\WriteContextFactoryInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\Config;
use PHPUnit\Framework\TestCase;

/**
 * The order "A to Z" the container builds collates by the locale the store view is set to
 */
class NameOrderTest extends TestCase
{
    #[Config('general/locale/code', 'sv_SE', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheNameOrderFollowsTheLocaleSetForTheStoreView(): void
    {
        $store = Objects::get(StoreManagerInterface::class)->getStore('default');
        $storeId = (int)$store->getId();
        $facts = Objects::get(FactFactoryInterface::class);
        $categories = [];
        $titles = [];
        foreach (['Öl', 'Zebra', 'Oliv'] as $index => $name) {
            $categories[] = $facts->category(10 + $index, 2, $name, '', true, true, '');
            $titles[10 + $index] = $name;
        }
        $context = Objects::get(WriteContextFactoryInterface::class)->context($storeId, 'default', 1, null);

        $ordered = Objects::get(CategoryOrders::class)->get('name')->sort($categories, $titles, $context);

        self::assertSame(['Oliv', 'Zebra', 'Öl'], array_map(
            static fn (CategoryFactInterface $category): string => $category->getName(),
            $ordered
        ));
    }
}
