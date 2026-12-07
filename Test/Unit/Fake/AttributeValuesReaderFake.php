<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Catalogue\AttributeValueFact;
use Hryvinskyi\MegaMenu\Model\Catalogue\AttributeValuesReaderInterface;

/**
 * The values of filterable attributes a test gives each category, the same in every store view
 *
 * A value a test marks as only on products out of stock is answered only when every listed product is asked for.
 * An attribute or a category the test gave nothing has no value, as an attribute that is not filterable has none.
 */
class AttributeValuesReaderFake implements AttributeValuesReaderInterface
{
    /**
     * @var array<int, array<string, list<array{AttributeValueFact, bool}>>> category → attribute → value, in stock
     */
    private array $values = [];

    /**
     * Give a category's listed products a value of an attribute
     *
     * @param int $categoryId
     * @param string $attributeCode
     * @param int $optionId
     * @param string $label
     * @param int $count
     * @param string $swatch
     * @param bool $inStock false when only products out of stock have it
     * @return $this
     */
    public function value(
        int $categoryId,
        string $attributeCode,
        int $optionId,
        string $label,
        int $count = 1,
        string $swatch = '',
        bool $inStock = true
    ): self {
        $this->values[$categoryId][$attributeCode][] = [
            new AttributeValueFact($optionId, $label, $count, $swatch),
            $inStock,
        ];

        return $this;
    }

    public function valuesIn(int $storeId, int $categoryId, string $attributeCode, bool $inStockOnly): array
    {
        $answer = [];
        foreach ($this->values[$categoryId][$attributeCode] ?? [] as [$value, $inStock]) {
            if ($inStock || !$inStockOnly) {
                $answer[] = $value;
            }
        }

        return $answer;
    }
}
