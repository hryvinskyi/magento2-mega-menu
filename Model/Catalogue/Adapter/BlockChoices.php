<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Adapter;

use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Hryvinskyi\MegaMenuApi\Api\Editing\BlockChoicesInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\FieldDescriptionFactoryInterface;
use Magento\Catalog\Model\ResourceModel\Product\Attribute\CollectionFactory;
use Magento\Framework\App\ResourceConnection;

/**
 * Reads block choices in bulk, without loading block content or individual attribute sources.
 */
class BlockChoices implements BlockChoicesInterface
{
    /**
     * @param CmsBlockReader $blocks
     * @param CollectionFactory $attributes
     * @param ResourceConnection $resource
     * @param RowValues $rows
     * @param FieldDescriptionFactoryInterface $fields
     */
    public function __construct(
        private readonly CmsBlockReader $blocks,
        private readonly CollectionFactory $attributes,
        private readonly ResourceConnection $resource,
        private readonly RowValues $rows,
        private readonly FieldDescriptionFactoryInterface $fields
    ) {
    }

    /**
     * @inheritDoc
     */
    public function cmsBlocks(int $storeId): array
    {
        $select = $this->blocks->enabledIn($storeId)
            ->columns(['block.identifier', 'block.title'])
            ->order('block.identifier ASC');
        $choices = [];
        foreach ($this->resource->getConnection()->fetchAll($select) as $row) {
            if (is_array($row)) {
                $identifier = $this->rows->text($row, 'identifier');
                $choices[$identifier] ??= $this->fields->option($identifier, $this->rows->text($row, 'title'));
            }
        }

        return array_values($choices);
    }

    /**
     * @inheritDoc
     */
    public function filterAttributes(int $storeId): array
    {
        $attributes = $this->attributes->create();
        $attributes->addIsFilterableFilter()->addStoreLabel($storeId);
        $select = $attributes->getSelect()
            ->where(
                "(main_table.backend_type = 'int' AND main_table.frontend_input IN ('select', 'boolean'))"
                . " OR (main_table.backend_type = 'text' AND main_table.frontend_input = 'multiselect')"
            )
            ->order(['additional_table.position ASC', 'main_table.attribute_code ASC']);
        $choices = [];
        foreach ($attributes->getConnection()->fetchAll($select) as $row) {
            if (is_array($row)) {
                $choices[] = $this->fields->option(
                    $this->rows->text($row, 'attribute_code'),
                    $this->rows->text($row, 'store_label')
                );
            }
        }

        return $choices;
    }
}
