<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Catalogue;

use Hryvinskyi\MegaMenu\Model\Catalogue\AttributeValueFactInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\AttributeValuesReaderInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\Editing\FilterValuesInterface;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Catalog\Test\Fixture\SelectAttribute as SelectAttributeFixture;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DataObject;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The values a category's listed products have, read from the store view's indexes, labels and swatches
 */
#[DbIsolation(true)]
class AttributeValuesReaderTest extends TestCase
{
    private const DEFAULT_STORE_VIEW = 1;
    private const OUT_OF_STOCK = ['stock_item' => ['qty' => 0, 'is_in_stock' => false]];

    #[
        DataFixture(
            SelectAttributeFixture::class,
            ['attribute_code' => 'mm_colour', 'is_filterable' => true],
            as: 'colour'
        ),
        DataFixture(CategoryFixture::class, as: 'category'),
        DataFixture(
            ProductFixture::class,
            ['category_ids' => ['$category.id$'], 'mm_colour' => '$colour.option_1$'],
            as: 'firstInStock'
        ),
        DataFixture(
            ProductFixture::class,
            [
                'category_ids' => ['$category.id$'],
                'mm_colour' => '$colour.option_1$',
                'visibility' => Visibility::VISIBILITY_IN_SEARCH,
            ],
            as: 'firstSearchOnly'
        ),
        DataFixture(
            ProductFixture::class,
            [
                'category_ids' => ['$category.id$'],
                'mm_colour' => '$colour.option_2$',
                'extension_attributes' => self::OUT_OF_STOCK,
            ],
            as: 'secondOutOfStock'
        ),
    ]
    public function testTheValuesOfListedProductsComeInTheAttributesOrderWithLabelsCountsAndSwatches(): void
    {
        $first = $this->option('option_1');
        $second = $this->option('option_2');
        $this->labelInDefaultStoreView($first, 'Rot');
        $this->labelInDefaultStoreView($second, 'Blau');
        $this->colourSwatch($first, '#cc0000');
        $this->forgetLoadedAttributes();
        $this->reindex();
        $reader = Objects::get(AttributeValuesReaderInterface::class);

        $all = $reader->valuesIn(self::DEFAULT_STORE_VIEW, $this->id('category'), 'mm_colour', false);
        $inStock = $reader->valuesIn(self::DEFAULT_STORE_VIEW, $this->id('category'), 'mm_colour', true);

        self::assertSame(
            [
                'every listed product' => [[$first, 'Rot', 1, '#cc0000'], [$second, 'Blau', 1, '']],
                'in stock only' => [[$first, 'Rot', 1, '#cc0000']],
            ],
            ['every listed product' => $this->rows($all), 'in stock only' => $this->rows($inStock)]
        );

        $values = Objects::get(FilterValuesInterface::class)
            ->of(self::DEFAULT_STORE_VIEW, $this->id('category'), 'mm_colour');
        self::assertNotEmpty($values);
        self::assertSame(['Rot', 1], [$values[0]->getLabel(), $values[0]->getCount()]);
    }

    /**
     * @param list<AttributeValueFactInterface> $values
     * @return list<array{int, string, int, string}>
     */
    private function rows(array $values): array
    {
        return array_map(
            static fn (AttributeValueFactInterface $value): array => [
                $value->getOptionId(),
                $value->getLabel(),
                $value->getCount(),
                $value->getSwatch(),
            ],
            $values
        );
    }

    private function option(string $label): int
    {
        $colour = DataFixtureStorageManager::getStorage()->get('colour');
        self::assertInstanceOf(DataObject::class, $colour);
        $id = $colour->getData($label);
        self::assertIsNumeric($id);

        return (int)$id;
    }

    private function labelInDefaultStoreView(int $optionId, string $label): void
    {
        $resource = Objects::get(ResourceConnection::class);
        $resource->getConnection()->insert(
            $resource->getTableName('eav_attribute_option_value'),
            ['option_id' => $optionId, 'store_id' => self::DEFAULT_STORE_VIEW, 'value' => $label]
        );
    }

    private function colourSwatch(int $optionId, string $colour): void
    {
        $resource = Objects::get(ResourceConnection::class);
        $resource->getConnection()->insert(
            $resource->getTableName('eav_attribute_option_swatch'),
            ['option_id' => $optionId, 'store_id' => 0, 'type' => 1, 'value' => $colour]
        );
    }

    /**
     * Labels written straight to their table reach an attribute loaded after this, as after a save in the admin
     */
    private function forgetLoadedAttributes(): void
    {
        Objects::get(EavConfig::class)->clear();
    }

    private function reindex(): void
    {
        $products = [$this->id('firstInStock'), $this->id('firstSearchOnly'), $this->id('secondOutOfStock')];
        $indexers = Objects::get(IndexerRegistry::class);
        $indexers->get('catalog_category_product')->reindexList([$this->id('category')]);
        $indexers->get('catalog_product_attribute')->reindexList($products);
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
