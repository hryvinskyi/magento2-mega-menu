<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Catalogue;

use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldChoiceInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\BlockChoicesInterface;
use Magento\Catalog\Test\Fixture\Attribute;
use Magento\Catalog\Test\Fixture\SelectAttribute;
use Magento\Cms\Test\Fixture\Block;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

#[DbIsolation(true)]
class BlockChoicesTest extends TestCase
{
    #[DataFixture(Block::class, ['identifier' => 'mm_old', 'active' => false])]
    public function testOnlyEnabledBlocksAreOfferedOnceWithTheStoreTitleBeforeTheGlobalTitle(): void
    {
        $this->blockIn(0, 'mm_promo', 'Offers');
        $this->blockIn(0, 'mm_footer', 'Footer');
        $this->blockIn(1, 'mm_promo', 'Angebote');
        $choices = Objects::get(BlockChoicesInterface::class)->cmsBlocks(1);
        $blocks = $this->labels($choices);

        self::assertCount(count($blocks), $choices);
        self::assertSame('Angebote', $blocks['mm_promo'] ?? null);
        self::assertSame('Footer', $blocks['mm_footer'] ?? null);
        self::assertArrayNotHasKey('mm_old', $blocks);
    }

    private function blockIn(int $storeId, string $identifier, string $title): void
    {
        $resource = Objects::get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $table = $resource->getTableName('cms_block');
        $connection->insert($table, ['identifier' => $identifier, 'title' => $title]);
        $block = $connection->select()->from($table, ['block_id'])
            ->where('identifier = ?', $identifier)
            ->where('title = ?', $title);
        $connection->insert($resource->getTableName('cms_block_store'), [
            'block_id' => $connection->fetchOne($block),
            'store_id' => $storeId,
        ]);
    }

    #[
        DataFixture(SelectAttribute::class, [
            'attribute_code' => 'mm_shade',
            'default_frontend_label' => 'Shade',
            'frontend_labels' => [['store_id' => 1, 'label' => 'Farbe']],
            'is_filterable' => true,
        ]),
        DataFixture(SelectAttribute::class, [
            'attribute_code' => 'mm_finish',
            'default_frontend_label' => 'Finish',
            'is_filterable' => 2,
        ]),
        DataFixture(SelectAttribute::class, ['attribute_code' => 'mm_hidden', 'is_filterable' => false]),
        DataFixture(Attribute::class, [
            'attribute_code' => 'mm_waterproof',
            'frontend_input' => 'boolean',
            'backend_type' => 'int',
            'is_filterable' => true,
        ]),
        DataFixture(Attribute::class, [
            'attribute_code' => 'mm_materials',
            'frontend_input' => 'multiselect',
            'backend_type' => 'text',
            'is_filterable' => true,
        ]),
        DataFixture(Attribute::class, [
            'attribute_code' => 'mm_cost',
            'frontend_input' => 'price',
            'backend_type' => 'decimal',
            'is_filterable' => true,
        ]),
        DataFixture(SelectAttribute::class, ['attribute_code' => 'mm_custom', 'is_filterable' => true]),
    ]
    public function testLayeredNavigationOffersBothFilterModesWithStoreLabelsAndDefaultFallback(): void
    {
        $resource = Objects::get(ResourceConnection::class);
        $resource->getConnection()->update(
            $resource->getTableName('eav_attribute'),
            ['backend_type' => 'text'],
            ['attribute_code = ?' => 'mm_custom']
        );
        $attributes = $this->labels(Objects::get(BlockChoicesInterface::class)->filterAttributes(1));

        self::assertSame('Farbe', $attributes['mm_shade'] ?? null);
        self::assertSame('Finish', $attributes['mm_finish'] ?? null);
        self::assertArrayNotHasKey('mm_hidden', $attributes);
        self::assertArrayHasKey('mm_waterproof', $attributes);
        self::assertArrayHasKey('mm_materials', $attributes);
        self::assertSame([], array_intersect_key($attributes, ['mm_cost' => true, 'mm_custom' => true]));
    }

    /**
     * @param list<FieldChoiceInterface> $choices
     * @return array<string, string>
     */
    private function labels(array $choices): array
    {
        $labels = [];
        foreach ($choices as $choice) {
            $labels[$choice->getValue()] = $choice->getLabel();
        }

        return $labels;
    }
}
