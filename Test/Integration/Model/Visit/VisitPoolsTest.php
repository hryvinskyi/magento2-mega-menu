<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Visit;

use Hryvinskyi\MegaMenu\Model\Visit\VisitFacts;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\PageTypesInterface;
use PHPUnit\Framework\TestCase;

/**
 * The facts a display rule may ask about and the types of page reach the pools the rules and the storefront read
 */
class VisitPoolsTest extends TestCase
{
    public function testTheFiveVisitFactsAreRegisteredAndThoseAboutThePageSaySo(): void
    {
        $aboutPage = [];
        foreach (Objects::get(VisitFacts::class)->all() as $fact) {
            $aboutPage[$fact->getCode()] = $fact->isAboutPage();
        }

        self::assertSame(
            [
                'customer_group' => false,
                'date' => false,
                'page_type' => true,
                'category_page' => true,
                'cms_page' => true,
            ],
            $aboutPage
        );
    }

    public function testEveryPageTypeIsFoundFromTheActionsItCovers(): void
    {
        $types = Objects::get(PageTypesInterface::class);
        $expected = [
            'cms_index_index' => 'home',
            'catalog_category_view' => 'category',
            'catalog_product_view' => 'product',
            'cms_page_view' => 'cms',
            'catalogsearch_result_index' => 'search',
            'catalogsearch_advanced_result' => 'search',
            'checkout_cart_index' => 'cart',
            'customer_account_edit' => 'account',
        ];
        $found = [];
        foreach (array_keys($expected) as $action) {
            $found[$action] = $types->ofAction($action);
        }

        self::assertSame($expected, $found);
        self::assertSame(
            ['home', 'category', 'product', 'cms', 'search', 'cart', 'account'],
            array_keys($types->all())
        );
    }
}
