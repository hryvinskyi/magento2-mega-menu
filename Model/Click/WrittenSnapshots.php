<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Hryvinskyi\MegaMenu\Model\Version\VersionStore;
use Hryvinskyi\MegaMenu\Model\Written\WrittenTable;
use Hryvinskyi\MegaMenuApi\Api\ScheduleInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

/**
 * A counter can advance only while its written snapshot is still current.
 *
 * @phpstan-import-type Snapshot from WrittenSnapshotsInterface
 */
class WrittenSnapshots implements WrittenSnapshotsInterface
{
    /**
     * @param ResourceConnection $resource
     * @param RowValues $rows
     * @param ScheduleInterface $schedule
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly RowValues $rows,
        private readonly ScheduleInterface $schedule
    ) {
    }

    /**
     * @inheritDoc
     */
    public function snapshot(int $menuId, int $storeId, string $revision, string $instant): ?array
    {
        // Check the next switch along with the revision before attributing what a page reports.
        $db = $this->resource->getConnection();
        $row = $db->fetchRow(
            $db->select()
                ->from($this->resource->getTableName(WrittenTable::NAME), [
                    WrittenTable::WRITTEN_AT, WrittenTable::NEXT_CHANGE_AT, WrittenTable::FLAGS,
                ])
                ->where('menu_id = ?', $menuId)
                ->where('store_id = ?', $storeId)
                ->where('revision = ?', $revision)
        );
        if (!is_array($row)) {
            return null;
        }
        $next = $this->rows->textOrNull($row, WrittenTable::NEXT_CHANGE_AT);
        if (($next !== null && $next <= $instant) || $next !== $this->schedule->nextSwitchAfter($menuId, $instant)) {
            return null;
        }

        $writtenAt = $this->rows->textOrNull($row, WrittenTable::WRITTEN_AT);
        $flags = json_decode($this->rows->text($row, WrittenTable::FLAGS), true);
        $source = is_array($flags) ? $flags['source'] ?? null : null;
        if ($writtenAt === null || !is_array($source) || !is_int($source['regular'] ?? null)
            || !is_int($source['effective'] ?? null) || !is_int($source['revision'] ?? null)
        ) {
            return null;
        }

        return ['writtenAt' => $writtenAt, 'source' => $source];
    }

    /**
     * Make a query return one row for the menu while the snapshot is current, and none afterwards.
     *
     * The row holds the menu, the store view, the columns given and the version, in this order.
     *
     * @param Select $select An empty query on the connection that will run it
     * @param int $menuId
     * @param int $storeId
     * @param string $revision
     * @param Snapshot $snapshot
     * @param array<string,string> $columns
     * @return Select
     */
    public function whileCurrent(
        Select $select,
        int $menuId,
        int $storeId,
        string $revision,
        array $snapshot,
        array $columns
    ): Select {
        $source = $snapshot['source'];

        return $select
            ->from(
                ['w' => $this->resource->getTableName(WrittenTable::NAME)],
                ['menu_id', 'store_id', ...$columns]
            )
            ->join(
                ['v' => $this->resource->getTableName(VersionStore::TABLE)],
                'v.menu_id = w.menu_id AND v.saved_at <= w.written_at',
                ['version_id']
            )
            ->where('v.version_id = ?', $source['effective'])
            ->where('v.revision = ?', $source['revision'])
            ->where("JSON_EXTRACT(w.flags, '$.source.regular') = ?", $source['regular'])
            ->where("JSON_EXTRACT(w.flags, '$.source.effective') = v.version_id")
            ->where("JSON_EXTRACT(w.flags, '$.source.revision') = v.revision")
            ->where('w.menu_id = ?', $menuId)
            ->where('w.store_id = ?', $storeId)
            ->where('w.revision = ?', $revision)
            ->where('w.written_at = ?', $snapshot['writtenAt']);
    }
}
