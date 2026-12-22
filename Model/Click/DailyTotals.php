<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

/**
 * The days of one table of totals, whatever it counts.
 */
class DailyTotals implements DailyTotalsInterface
{
    /**
     * @param ResourceConnection $resource
     * @param RowValues $rows
     * @param string $table
     * @param string $dayColumn
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly RowValues $rows,
        private readonly string $table,
        private readonly string $dayColumn
    ) {
    }

    /**
     * @inheritDoc
     */
    public function stores(): array
    {
        $db = $this->resource->getConnection();

        return $this->rows->ints($db->fetchCol(
            $db->select()->distinct()->from($this->resource->getTableName($this->table), ['store_id'])
        ));
    }

    /**
     * @inheritDoc
     */
    public function lastDay(int $storeId): ?string
    {
        $db = $this->resource->getConnection();

        return $this->one($db->select()
            ->from($this->resource->getTableName($this->table), ['day' => sprintf('MAX(%s)', $this->dayColumn)])
            ->where('store_id = ?', $storeId));
    }

    /**
     * @inheritDoc
     */
    public function removeBefore(int $storeId, string $day): void
    {
        $this->resource->getConnection()->delete($this->resource->getTableName($this->table), [
            'store_id = ?' => $storeId,
            $this->dayColumn . ' < ?' => $day,
        ]);
    }

    /**
     * Find the first retained day of a menu in the store views.
     *
     * @param int $menuId
     * @param list<int> $storeIds
     * @return string|null
     */
    public function firstDay(int $menuId, array $storeIds): ?string
    {
        $query = $this->scope($menuId, $storeIds);

        return $query === null
            ? null
            : $this->one($query->columns(['day' => sprintf('MIN(%s)', $this->dayColumn)]));
    }

    /**
     * Restrict totals to an inclusive range of local days; the caller names the columns.
     *
     * @param int $menuId
     * @param list<int> $storeIds
     * @param string $from
     * @param string $to
     * @return Select|null Null for a range or a list that selects nothing
     */
    public function period(int $menuId, array $storeIds, string $from, string $to): ?Select
    {
        if ($from > $to || !$this->isDay($from) || !$this->isDay($to)) {
            return null;
        }

        return $this->scope($menuId, $storeIds)
            ?->where($this->dayColumn . ' >= ?', $from)
            ->where($this->dayColumn . ' <= ?', $to);
    }

    /**
     * Check a calendar day in the reporting format.
     *
     * @param string $date
     * @return bool
     */
    private function isDay(string $date): bool
    {
        return preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $date, $parts) === 1
            && checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]);
    }

    /**
     * Select only the requested menu and store views.
     *
     * @param int $menuId
     * @param list<int> $storeIds
     * @return Select|null
     */
    private function scope(int $menuId, array $storeIds): ?Select
    {
        if ($storeIds === []) {
            return null;
        }

        return $this->resource->getConnection()->select()
            ->from($this->resource->getTableName($this->table), [])
            ->where('menu_id = ?', $menuId)
            ->where('store_id IN (?)', $storeIds);
    }

    /**
     * Read the day a query answers.
     *
     * @param Select $query
     * @return string|null
     */
    private function one(Select $query): ?string
    {
        $row = $this->resource->getConnection()->fetchRow($query);

        return is_array($row) ? $this->rows->textOrNull($row, 'day') : null;
    }
}
