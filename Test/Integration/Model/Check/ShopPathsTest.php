<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Check;

use Hryvinskyi\MegaMenu\Model\Check\Address\PathVerdict;
use Hryvinskyi\MegaMenu\Model\Check\Address\ShopPathsInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Cms\Test\Fixture\Page as PageFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The shop's address book, its CMS pages and its routes tell which paths answer, through the container's own lookups
 *
 * A path nothing answers at is missing, or left to a visit when a module of the shop brings a router of its own; both
 * are "not known to answer", which holds whatever modules the shop has.
 */
#[DbIsolation(true)]
class ShopPathsTest extends TestCase
{
    #[
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-path-bags']),
        DataFixture(PageFixture::class, ['identifier' => 'mm-path-care', 'title' => 'Care'])
    ]
    public function testTheShopKnowsThePathsItsRecordsAnswer(): void
    {
        $paths = [
            '/mm-path-bags.html?color=9',
            '/mm-path-care',
            '/customer/account/login',
            '/contact',
            '/mm-path-gone.html',
            '/customer/account/mm-path-gone',
            '/media/mm-path-care.jpg',
        ];
        $verdicts = Objects::get(ShopPathsInterface::class)->verdicts(1, $paths);

        self::assertEqualsCanonicalizing(
            array_slice($paths, 0, 4),
            array_keys($verdicts, PathVerdict::Answers, true)
        );
        self::assertSame(PathVerdict::Undecided, $verdicts['/media/mm-path-care.jpg']);
    }
}
