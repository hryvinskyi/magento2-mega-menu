<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickReportInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickVersionHistoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickVersionsInterface;
use Magento\Framework\App\ResourceConnection;

class ClickReport implements ClickReportInterface, ClickVersionsInterface, ClickVersionHistoryInterface
{
    private const DIMENSIONS = [ClickTable::DAY, 'store_id', 'top_key', 'link_key', 'phone'];

    /**
     * @param ResourceConnection $resource
     * @param RowValues $rows
     * @param DailyTotals $days
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly RowValues $rows,
        private readonly DailyTotals $days
    ) {
    }

    /**
     * @inheritDoc
     */
    public function daily(int $menuId, array $storeIds, string $from, string $to): array
    {
        $query = $this->days->period($menuId, $storeIds, $from, $to);
        if ($query === null) {
            return [];
        }
        $query->columns([...self::DIMENSIONS, 'clicks' => 'SUM(clicks)'])
            ->group(self::DIMENSIONS)
            ->order(self::DIMENSIONS);
        $days = [];
        foreach ($this->resource->getConnection()->fetchAll($query) as $row) {
            if (is_array($row)) {
                $days[] = [
                    'day' => $this->rows->text($row, ClickTable::DAY),
                    'storeId' => $this->rows->int($row, 'store_id'),
                    'top' => $this->rows->text($row, 'top_key'),
                    'link' => $this->rows->text($row, 'link_key'),
                    'phone' => $this->rows->int($row, 'phone') === 1,
                    'clicks' => $this->rows->int($row, 'clicks'),
                ];
            }
        }

        return $days;
    }

    /**
     * @inheritDoc
     */
    public function byDay(int $menuId, int $storeId, string $from, string $to): array
    {
        $query = $this->days->period($menuId, [$storeId], $from, $to);
        if ($query === null) {
            return [];
        }
        $dimensions = [ClickTable::DAY, 'phone', 'version_id'];
        $query->columns($dimensions)->group($dimensions)->order($dimensions);
        $versions = [];
        foreach ($this->resource->getConnection()->fetchAll($query) as $row) {
            if (is_array($row)) {
                $versions[] = [
                    'day' => $this->rows->text($row, ClickTable::DAY),
                    'phone' => $this->rows->int($row, 'phone') === 1,
                    'version' => $this->rows->int($row, 'version_id'),
                ];
            }
        }

        return $versions;
    }

    /**
     * @inheritDoc
     */
    public function ids(int $menuId, array $storeIds, string $from, string $to, ?bool $phone = null): array
    {
        $query = $this->days->period($menuId, $storeIds, $from, $to);
        if ($query === null) {
            return [];
        }
        if ($phone !== null) {
            $query->where('phone = ?', (int)$phone);
        }
        $query->distinct()->columns('version_id')->order('version_id');

        return $this->rows->ints($this->resource->getConnection()->fetchCol($query));
    }

    /**
     * @inheritDoc
     */
    public function since(int $menuId, array $storeIds): ?string
    {
        return $this->days->firstDay($menuId, $storeIds);
    }
}
