<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Hryvinskyi\MegaMenuApi\Api\Click\OpeningReportInterface;
use Magento\Framework\App\ResourceConnection;

class OpeningReport implements OpeningReportInterface
{
    private const DIMENSIONS = [OpeningTable::DAY, 'store_id', 'top_key', 'phone'];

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
        $query->columns([...self::DIMENSIONS, 'opens' => 'SUM(opens)', 'followed' => 'SUM(followed)'])
            ->group(self::DIMENSIONS)
            ->order(self::DIMENSIONS);
        $days = [];
        foreach ($this->resource->getConnection()->fetchAll($query) as $row) {
            if (is_array($row)) {
                $days[] = [
                    'day' => $this->rows->text($row, OpeningTable::DAY),
                    'storeId' => $this->rows->int($row, 'store_id'),
                    'top' => $this->rows->text($row, 'top_key'),
                    'phone' => $this->rows->int($row, 'phone') === 1,
                    'opens' => $this->rows->int($row, 'opens'),
                    'followed' => $this->rows->int($row, 'followed'),
                ];
            }
        }

        return $days;
    }

    /**
     * @inheritDoc
     */
    public function since(int $menuId, array $storeIds): ?string
    {
        return $this->days->firstDay($menuId, $storeIds);
    }
}
