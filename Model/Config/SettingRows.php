<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Config;

use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Magento\Framework\App\ResourceConnection;

class SettingRows implements SettingRowsInterface
{
    private const TABLE = 'core_config_data';

    /**
     * @param ResourceConnection $resource
     * @param RowValues $rows
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly RowValues $rows
    ) {
    }

    /**
     * @inheritDoc
     */
    public function writtenAt(string $path, string $scope, int $scopeId): ?string
    {
        $db = $this->resource->getConnection();
        $row = $db->fetchRow(
            $db->select()->from($this->resource->getTableName(self::TABLE), ['updated_at'])
                ->where('path = ?', $path)
                ->where('scope = ?', $scope)
                ->where('scope_id = ?', $scopeId)
        );

        return is_array($row) ? $this->rows->textOrNull($row, 'updated_at') : null;
    }
}
