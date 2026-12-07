<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Block;

use Hryvinskyi\MegaMenu\Model\Block\BlockKinds;
use Hryvinskyi\MegaMenu\Model\Catalogue\ShownCategoriesInterface;
use Hryvinskyi\MegaMenu\Model\Write\WriteContextFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Write\WriteSession;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Catalog\Test\Fixture\SelectAttribute as SelectAttributeFixture;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * Filter links written over the real catalogue: a category whose products are of two colours, one of them only on a
 * product out of stock
 */
#[DbIsolation(true)]
class FilterLinksTest extends TestCase
{
    private const DEFAULT_STORE_VIEW = 1;
    private const SHOW_OUT_OF_STOCK = 'cataloginventory/options/show_out_of_stock';

    #[
        DataFixture(
            SelectAttributeFixture::class,
            ['attribute_code' => 'mm_colour', 'is_filterable' => true],
            as: 'colour'
        ),
        DataFixture(SelectAttributeFixture::class, ['attribute_code' => 'mm_plain'], as: 'plain'),
        DataFixture(CategoryFixture::class, as: 'category'),
        DataFixture(
            ProductFixture::class,
            [
                'category_ids' => ['$category.id$'],
                'mm_colour' => '$colour.option_1$',
                'mm_plain' => '$plain.option_1$',
            ],
            as: 'inStock'
        ),
        DataFixture(
            ProductFixture::class,
            [
                'category_ids' => ['$category.id$'],
                'mm_colour' => '$colour.option_2$',
                'extension_attributes' => ['stock_item' => ['qty' => 0, 'is_in_stock' => false]],
            ],
            as: 'outOfStock'
        ),
    ]
    public function testThereIsOneLinkForEachValueOfAListedProductLeadingToTheCategoryNarrowedToIt(): void
    {
        $this->reindex();
        $category = Objects::get(ShownCategoriesInterface::class)->get(self::DEFAULT_STORE_VIEW, $this->id('category'));
        self::assertNotNull($category);
        $first = $category->getUrl() . '?mm_colour=' . $this->option('colour', 'option_1');
        $second = $category->getUrl() . '?mm_colour=' . $this->option('colour', 'option_2');

        self::assertSame(
            [
                'the shop hides out-of-stock products' => [['option_1', $first]],
                'the shop shows them' => [['option_1', $first], ['option_2', $second]],
                'an attribute not used in layered navigation' => null,
            ],
            [
                'the shop hides out-of-stock products' => $this->links('mm_colour', false),
                'the shop shows them' => $this->links('mm_colour', true),
                'an attribute not used in layered navigation' => $this->links('mm_plain', false),
            ]
        );
    }

    /**
     * The title and address of each link a filter block over the category writes; null when it is left out
     *
     * @return list<array{string, string|null}>|null
     */
    private function links(string $attributeCode, bool $showOutOfStock): ?array
    {
        $config = Objects::get(MutableScopeConfigInterface::class);
        $config->setValue(self::SHOW_OUT_OF_STOCK, (int)$showOutOfStock, ScopeInterface::SCOPE_STORE, 'default');
        try {
            Objects::get(WriteSession::class)->start([]);
            $block = Objects::get(BlockKinds::class)->get('filter')->write(
                $this->part($attributeCode),
                Objects::get(WriteContextFactoryInterface::class)->context(self::DEFAULT_STORE_VIEW, 'default', 1, null)
            );
        } finally {
            $config->setValue(self::SHOW_OUT_OF_STOCK, 0, ScopeInterface::SCOPE_STORE, 'default');
        }

        return $block === null ? null : array_map(
            static fn (WrittenEntryInterface $entry): array => [$entry->getTitle(), $entry->getLink()?->getUrl()],
            $block->getEntries()
        );
    }

    private function part(string $attributeCode): PartInterface
    {
        $tree = Objects::get(TreeParserInterface::class)->parse((string)json_encode(['v' => 1, 'kids' => [[
            'id' => 'i_colours', 'k' => 'item', 't' => ['*' => 'Colours'], 'link' => ['k' => 'none'], 'sub' => 'mega',
            'kids' => [['id' => 'c_1', 'k' => 'col', 'w' => 12, 'kids' => [[
                'id' => 'b_1', 'k' => 'filter', 'attr' => $attributeCode,
                'cat' => ['k' => 'cat', 'id' => $this->id('category')],
            ]]]],
        ]]]));
        $part = $tree->find('b_1');
        self::assertNotNull($part);

        return $part;
    }

    private function reindex(): void
    {
        $indexers = Objects::get(IndexerRegistry::class);
        $indexers->get('catalog_category_product')->reindexList([$this->id('category')]);
        $indexers->get('catalog_product_attribute')->reindexList([$this->id('inStock'), $this->id('outOfStock')]);
    }

    private function option(string $attribute, string $label): int
    {
        $object = DataFixtureStorageManager::getStorage()->get($attribute);
        self::assertInstanceOf(DataObject::class, $object);
        $id = $object->getData($label);
        self::assertIsNumeric($id);

        return (int)$id;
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
