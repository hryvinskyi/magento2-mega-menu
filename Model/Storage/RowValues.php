<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Storage;

/**
 * Reads the columns of a row the database answered, each as the type its column holds
 *
 * The database driver answers every column as a text or null; a column that is absent reads as empty.
 */
class RowValues
{
    /**
     * A whole-number column
     *
     * @param array<array-key,mixed> $row
     * @param string $column
     * @return int
     */
    public function int(array $row, string $column): int
    {
        $value = $row[$column] ?? null;

        return is_numeric($value) ? (int)$value : 0;
    }

    /**
     * The whole numbers of one column read down several rows, in their order
     *
     * @param array<array-key,mixed> $column
     * @return list<int>
     */
    public function ints(array $column): array
    {
        $numbers = [];
        foreach ($column as $value) {
            if (is_numeric($value)) {
                $numbers[] = (int)$value;
            }
        }

        return $numbers;
    }

    /**
     * A whole-number column that may be null
     *
     * @param array<array-key,mixed> $row
     * @param string $column
     * @return int|null
     */
    public function intOrNull(array $row, string $column): ?int
    {
        $value = $row[$column] ?? null;

        return is_numeric($value) ? (int)$value : null;
    }

    /**
     * A text column
     *
     * @param array<array-key,mixed> $row
     * @param string $column
     * @return string
     */
    public function text(array $row, string $column): string
    {
        return $this->textOrNull($row, $column) ?? '';
    }

    /**
     * A text column that may be null
     *
     * @param array<array-key,mixed> $row
     * @param string $column
     * @return string|null
     */
    public function textOrNull(array $row, string $column): ?string
    {
        $value = $row[$column] ?? null;

        return is_scalar($value) ? (string)$value : null;
    }
}
