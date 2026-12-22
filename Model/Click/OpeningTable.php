<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

/** Daily counters of opened submenus, kept apart from the clicks because they arrive in bulk. */
class OpeningTable implements OpeningTotalsInterface
{
    public const NAME = 'hryvinskyi_mega_menu_open';
    public const DAY = 'open_day';

    /**
     * @param ResourceConnection $resource
     * @param WrittenSnapshots $snapshots
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly WrittenSnapshots $snapshots
    ) {
    }

    /**
     * @inheritDoc
     */
    public function add(
        int $menuId,
        int $storeId,
        string $revision,
        array $snapshot,
        string $day,
        array $openings,
        bool $phone
    ): bool {
        $db = $this->resource->getConnection();
        // The added numbers carry names of their own: the update reads the bare names as the stored columns.
        $added = $db->select()->union(
            array_fill(0, count($openings), 'SELECT ? AS bar_key, ? AS more_opens, ? AS more_followed'),
            Select::SQL_UNION_ALL
        );
        $select = $this->snapshots
            ->whileCurrent($db->select(), $menuId, $storeId, $revision, $snapshot, [
                self::DAY => '(?)',
                'phone' => '(?)',
            ])
            ->joinCross(['i' => $added], ['bar_key', 'more_opens', 'more_followed']);
        $insert = $db->insertFromSelect(
            $select,
            $this->resource->getTableName(self::NAME),
            ['menu_id', 'store_id', self::DAY, 'phone', 'version_id', 'top_key', 'opens', 'followed']
        );
        $values = [$day, (int)$phone];
        foreach ($openings as $opening) {
            array_push($values, $opening['top'], $opening['opens'], $opening['followed']);
        }
        $statement = $db->query(
            $insert . ' ON DUPLICATE KEY UPDATE opens = opens + VALUES(opens),'
            . ' followed = followed + VALUES(followed)',
            $values
        );

        return $statement->rowCount() > 0;
    }
}
