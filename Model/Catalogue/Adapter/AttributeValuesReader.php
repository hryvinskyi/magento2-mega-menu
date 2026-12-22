<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Adapter;

use Hryvinskyi\MegaMenu\Model\Catalogue\AttributeValuesReaderInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\FactFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\SwatchValue;
use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Magento\Catalog\Api\ProductAttributeRepositoryInterface;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Swatches\Helper\Data as Swatches;

/**
 * Reads the values a category's listed products have from the store view's indexes
 *
 * The products a category lists, in stock where asked, are those `ListedProducts` selects. Their values come from
 * the store view's index of filterable attributes, counted in one query. Labels come from the attribute's source in
 * the store view, in the attribute's option order; swatches from the swatches module's reader.
 */
class AttributeValuesReader implements AttributeValuesReaderInterface
{
    /**
     * @param ResourceConnection $resource
     * @param ListedProducts $listed
     * @param ProductAttributeRepositoryInterface $attributes
     * @param Swatches $swatches
     * @param SwatchValue $swatchValue
     * @param FactFactoryInterface $facts
     * @param RowValues $rows
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly ListedProducts $listed,
        private readonly ProductAttributeRepositoryInterface $attributes,
        private readonly Swatches $swatches,
        private readonly SwatchValue $swatchValue,
        private readonly FactFactoryInterface $facts,
        private readonly RowValues $rows
    ) {
    }

    /**
     * @inheritDoc
     */
    public function valuesIn(int $storeId, int $categoryId, string $attributeCode, bool $inStockOnly): array
    {
        $attribute = $this->filterable($attributeCode);
        $attributeId = $attribute?->getAttributeId();
        if ($attribute === null || !is_numeric($attributeId)) {
            return [];
        }
        $counts = $this->counts($storeId, $categoryId, (int)$attributeId, $inStockOnly);
        if ($counts === []) {
            return [];
        }
        $swatches = $this->swatches->getSwatchesByOptionsId(array_keys($counts));

        $values = [];
        foreach ($this->options($attribute, $storeId) as $optionId => $label) {
            if (isset($counts[$optionId])) {
                $swatch = $swatches[$optionId] ?? [];
                $values[] = $this->facts->attributeValue(
                    $optionId,
                    $label,
                    $counts[$optionId],
                    $this->swatchValue->of(
                        is_array($swatch) ? $this->rows->int($swatch, 'type') : -1,
                        is_array($swatch) ? $this->rows->text($swatch, 'value') : ''
                    )
                );
            }
        }

        return $values;
    }

    /**
     * The attribute with the code when it is filterable
     *
     * @param string $code
     * @return AbstractAttribute|null
     */
    private function filterable(string $code): ?AbstractAttribute
    {
        try {
            $attribute = $this->attributes->get($code);
        } catch (NoSuchEntityException) {
            return null;
        }

        return $attribute instanceof AbstractAttribute && $attribute->getIsFilterable() ? $attribute : null;
    }

    /**
     * How many listed products have each value
     *
     * @param int $storeId
     * @param int $categoryId
     * @param int $attributeId
     * @param bool $inStockOnly
     * @return array<int, int> option ID → products
     */
    private function counts(int $storeId, int $categoryId, int $attributeId, bool $inStockOnly): array
    {
        $connection = $this->resource->getConnection();
        $counts = $connection->select()
            ->from(
                ['value' => $this->resource->getTableName('catalog_product_index_eav')],
                ['option_id' => 'value.value', 'products' => 'COUNT(DISTINCT value.entity_id)']
            )
            ->join(
                ['listed' => $this->listed->select($storeId, [$categoryId], $inStockOnly)],
                'listed.product_id = value.entity_id',
                []
            )
            ->where('value.attribute_id = ?', $attributeId)
            ->where('value.store_id = ?', $storeId)
            ->group('value.value');

        $answer = [];
        foreach ($connection->fetchAll($counts) as $row) {
            if (is_array($row)) {
                $answer[$this->rows->int($row, 'option_id')] = $this->rows->int($row, 'products');
            }
        }

        return $answer;
    }

    /**
     * The labels of the attribute's options in the store view, in the attribute's own option order
     *
     * A source reads its labels for the store view its attribute names. The attribute is the instance the whole
     * request shares, so the store view is set on it only for this read and its own is put back afterwards. An
     * option without an ID, such as the empty choice a source puts first, is not a value.
     *
     * @param AbstractAttribute $attribute
     * @param int $storeId
     * @return array<int, string> option ID → label
     */
    private function options(AbstractAttribute $attribute, int $storeId): array
    {
        $previous = $attribute->getData('store_id');
        $attribute->setData('store_id', $storeId);
        try {
            $all = $attribute->getSource()->getAllOptions();
        } finally {
            $attribute->setData('store_id', $previous);
        }
        $options = [];
        foreach ($all as $option) {
            $value = is_array($option) ? ($option['value'] ?? null) : null;
            $label = is_array($option) ? ($option['label'] ?? '') : '';
            if (is_numeric($value)) {
                $options[(int)$value] = is_scalar($label) || $label instanceof \Stringable ? (string)$label : '';
            }
        }

        return $options;
    }
}
