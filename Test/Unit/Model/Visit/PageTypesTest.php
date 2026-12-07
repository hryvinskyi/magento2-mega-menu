<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Visit;

use Hryvinskyi\MegaMenu\Model\Visit\PageType;
use Hryvinskyi\MegaMenu\Model\Visit\PageTypes;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The page type of a request is the type that names its action, or one of the beginnings of it
 */
class PageTypesTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function actions(): array
    {
        return [
            'an action a type names' => ['catalog_category_view', 'category'],
            'an action that begins with what a type names as a beginning' => ['customer_account_edit', 'account'],
            'an action that begins with an action a type names, and is another' => ['catalog_category_viewall', ''],
            'an action no type names' => ['catalog_product_view', ''],
        ];
    }

    #[DataProvider('actions')]
    public function testThePageTypeOfARequestIsFoundByItsAction(string $action, string $pageType): void
    {
        $types = new PageTypes([
            new PageType('category', 'Category', ['catalog_category_view']),
            new PageType('account', 'Customer account', [], ['customer_account_']),
        ]);

        self::assertSame($pageType, $types->ofAction($action));
    }
}
