<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Catalogue;

use Hryvinskyi\MegaMenu\Model\Catalogue\PageCategoriesInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreAddressInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\Model\AbstractModel;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * Pages of the real catalogue, found by the addresses the shop generated for them
 */
#[DbIsolation(true)]
class PageCategoriesTest extends TestCase
{
    #[
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-bags'], as: 'bags'),
        DataFixture(
            CategoryFixture::class,
            ['parent_id' => '$bags.id$', 'name' => 'Totes', 'url_key' => 'mm-totes'],
            as: 'totes'
        ),
        DataFixture(CategoryFixture::class, ['is_active' => false, 'url_key' => 'mm-hidden'], as: 'hidden'),
        DataFixture(
            ProductFixture::class,
            ['url_key' => 'mm-tote', 'category_ids' => ['$bags.id$', '$totes.id$', '$hidden.id$']]
        ),
    ]
    public function testAPageStandsWhereItsAddressAndTheShownCategoriesPutIt(): void
    {
        $bags = $this->id('bags');
        $totes = $this->id('totes');
        $base = (string)preg_replace('~^[a-z]+://[^/]*~', '', Objects::get(StoreAddressInterface::class)->baseUrl(1));
        $found = [];
        foreach (['mm-bags/mm-totes.html', 'mm-tote.html', 'mm-hidden.html', 'no-such-page', ''] as $address) {
            $found[$address] = Objects::get(PageCategoriesInterface::class)->pathsOf(1, $base . $address);
        }
        self::assertSame([
            'mm-bags/mm-totes.html' => [[$bags, $totes]],
            'mm-tote.html' => [[$bags], [$bags, $totes]],
            'mm-hidden.html' => [],
            'no-such-page' => [],
            '' => [],
        ], $found);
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
