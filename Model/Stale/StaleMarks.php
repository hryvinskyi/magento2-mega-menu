<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Stale;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Sql\ExpressionFactory;

/**
 * Keeps the marks in their table on the default connection, the one the catalogue's saves run on
 *
 * A marking inserts its reason or raises its counter in one statement; the moment a reason was first marked is kept,
 * so a pass names its work after the oldest reason.
 */
class StaleMarks implements StaleMarksInterface
{
    private const TABLE = 'hryvinskyi_mega_menu_stale';
    private const REASON = 'reason';
    private const MARK = 'mark';
    private const MARKED_AT = 'marked_at';
    private const INSTANT = 'Y-m-d H:i:s';

    /**
     * @param ResourceConnection $resource
     * @param UtcClockInterface $clock
     * @param RowValues $values
     * @param ExpressionFactory $expressions Creates the raised counter of the statement
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly UtcClockInterface $clock,
        private readonly RowValues $values,
        private readonly ExpressionFactory $expressions
    ) {
    }

    /**
     * @inheritDoc
     */
    public function mark(string $reason): void
    {
        $this->resource->getConnection()->insertOnDuplicate(
            $this->resource->getTableName(self::TABLE),
            [
                self::REASON => $reason,
                self::MARK => 1,
                self::MARKED_AT => $this->clock->now()->format(self::INSTANT),
            ],
            [self::MARK => $this->expressions->create(['expression' => self::MARK . ' + 1'])]
        );
    }

    /**
     * @inheritDoc
     */
    public function read(): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName(self::TABLE), [self::REASON, self::MARK])
            ->order([self::MARKED_AT, self::REASON]);
        $marks = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (is_array($row)) {
                $marks[$this->values->text($row, self::REASON)] = $this->values->int($row, self::MARK);
            }
        }

        return $marks;
    }

    /**
     * @inheritDoc
     */
    public function remove(array $read): void
    {
        if ($read === []) {
            return;
        }
        $connection = $this->resource->getConnection();
        $conditions = [];
        foreach ($read as $reason => $counter) {
            $conditions[] = '(' . $connection->quoteInto(self::REASON . ' = ?', $reason)
                . ' AND ' . $connection->quoteInto(self::MARK . ' = ?', $counter) . ')';
        }
        $connection->delete($this->resource->getTableName(self::TABLE), implode(' OR ', $conditions));
    }
}
