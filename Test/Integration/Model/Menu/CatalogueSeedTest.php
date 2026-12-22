<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Menu;

use Hryvinskyi\CategoryAvailability\Api\AvailabilityRefreshInterface;
use Hryvinskyi\MegaMenu\Model\Write\MenuBuilder;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuManagementInterface;
use Hryvinskyi\MegaMenuApi\Api\NewMenuFactoryInterface;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Model\AbstractModel;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * A menu created from the catalogue is one category group whose draft, built over a real catalogue, follows the
 * catalogue's top level two levels deep in the catalogue's own order, leaving out a category with nothing a visitor
 * can buy
 */
#[DbIsolation(true)]
class CatalogueSeedTest extends TestCase
{
    private const DEFAULT_STORE_VIEW = 1;
    private const CATEGORIES = ['bags', 'totes', 'clutches', 'shoes', 'boots', 'hats'];

    /**
     * The one part a menu created from the catalogue holds: a category group
     */
    private const CATEGORY_GROUP = 'cats';

    #[
        DataFixture(CategoryFixture::class, ['name' => 'Seed Bags', 'position' => 20], as: 'bags'),
        DataFixture(CategoryFixture::class, ['name' => 'Seed Totes', 'parent_id' => '$bags.id$'], as: 'totes'),
        DataFixture(CategoryFixture::class, ['name' => 'Seed Clutches', 'parent_id' => '$bags.id$'], as: 'clutches'),
        DataFixture(CategoryFixture::class, ['name' => 'Seed Shoes', 'position' => 10], as: 'shoes'),
        DataFixture(CategoryFixture::class, ['name' => 'Seed Boots', 'parent_id' => '$shoes.id$'], as: 'boots'),
        DataFixture(CategoryFixture::class, ['name' => 'Seed Hats', 'parent_id' => '$shoes.id$'], as: 'hats'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$totes.id$']], as: 'tote'),
        DataFixture(
            ProductFixture::class,
            [
                'category_ids' => ['$clutches.id$'],
                'extension_attributes' => ['stock_item' => ['qty' => 0, 'is_in_stock' => false]],
            ],
            as: 'clutch'
        ),
        DataFixture(ProductFixture::class, ['category_ids' => ['$boots.id$']], as: 'boot'),
    ]
    public function testTheDraftIsOneCategoryGroupThatFollowsTheCatalogueAndLeavesOutEmptyCategories(): void
    {
        $ids = array_map(fn (string $name): int => $this->id($name), self::CATEGORIES);
        Objects::get(IndexerRegistry::class)->get('catalog_category_product')->reindexList($ids);
        Objects::get(AvailabilityRefreshInterface::class)->refreshAll();
        $menu = Objects::get(MenuManagementInterface::class)->create(
            Objects::get(NewMenuFactoryInterface::class)->create('Catalogue menu', MenuInterface::PLACE_MANUAL, []),
            'admin'
        );
        $version = Menus::versions()->draftOf($menu->getId());
        $draft = $version->getTree();
        $design = $version->getDesign();
        self::assertNotNull($draft);
        self::assertNotNull($design);

        $written = Objects::get(MenuBuilder::class)->build($menu, $draft, $design, self::DEFAULT_STORE_VIEW);

        self::assertSame(
            [self::CATEGORY_GROUP],
            array_map(static fn (PartInterface $part): string => $part->getKind(), $draft->getParts())
        );
        self::assertSame(
            ['Seed Shoes' => ['Seed Boots'], 'Seed Bags' => ['Seed Totes']],
            $this->ours($written->getEntries(), $ids)
        );
    }

    /**
     * The fixture's categories among entries, by title, each with the titles of the fixture's categories under it
     *
     * @param list<WrittenEntryInterface> $entries
     * @param list<int> $ids
     * @return array<string, list<string>>
     */
    private function ours(array $entries, array $ids): array
    {
        $ours = [];
        foreach ($entries as $entry) {
            if (!in_array($this->categoryOf($entry), $ids, true)) {
                continue;
            }
            $ours[$entry->getTitle()] = array_keys($this->ours($entry->getSubmenu()?->getEntries() ?? [], $ids));
        }

        return $ours;
    }

    /**
     * The category an entry of a category group stands for, from its key `<group id>:<category id>`
     */
    private function categoryOf(WrittenEntryInterface $entry): int
    {
        $key = explode(':', $entry->getKey());

        return (int)end($key);
    }

    private function id(string $name): int
    {
        $fixture = DataFixtureStorageManager::getStorage()->get($name);
        self::assertInstanceOf(AbstractModel::class, $fixture);
        $id = $fixture->getId();
        self::assertIsNumeric($id);

        return (int)$id;
    }
}
