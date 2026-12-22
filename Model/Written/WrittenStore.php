<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

use Hryvinskyi\MegaMenu\Model\Menu\MenuTables;
use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;

/**
 * Keeps the written menus in their table on the default connection
 *
 * @phpstan-import-type DueRow from DueWrittenMenusInterface
 *
 * A head is read with the menu's identifier from the menu table in the same query; the head of the menu a header
 * shows is the header slot joined to the menu and to its written menu, one query whether the written menu is there
 * or not.
 */
class WrittenStore implements
    WrittenHeadsInterface,
    WrittenDocumentsInterface,
    WrittenStorageInterface,
    WrittenPlacesInterface,
    DueWrittenMenusInterface,
    CheckedDaysInterface
{
    private const CODE = 'menu_code';
    private const FOUND = 'found_menu_id';
    private const WRITTEN = 'w';
    private const MENU = 'm';
    private const HEADER = 'h';
    private const NO_DAYS = '[]';

    /**
     * @param ResourceConnection $resource
     * @param HeadColumns $heads
     * @param RowValues $values
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly HeadColumns $heads,
        private readonly RowValues $values
    ) {
    }

    /**
     * @inheritDoc
     */
    public function head(int $menuId, int $storeId): ?WrittenHeadInterface
    {
        $select = $this->connection()->select()
            ->from([self::WRITTEN => $this->table(WrittenTable::NAME)], $this->headColumns())
            ->join(
                [self::MENU => $this->table(MenuTables::MENU)],
                self::MENU . '.' . MenuTables::MENU_ID . ' = ' . self::WRITTEN . '.' . WrittenTable::MENU_ID,
                [self::CODE => MenuTables::CODE]
            )
            ->where(self::WRITTEN . '.' . WrittenTable::MENU_ID . ' = ?', $menuId)
            ->where(self::WRITTEN . '.' . WrittenTable::STORE_ID . ' = ?', $storeId);
        $row = $this->connection()->fetchRow($select);

        return is_array($row)
            ? $this->heads->head($row, $menuId, $storeId, $this->values->text($row, self::CODE))
            : null;
    }

    /**
     * @inheritDoc
     */
    public function headerOf(int $storeId): ?array
    {
        $select = $this->connection()->select()
            ->from([self::HEADER => $this->table(MenuTables::HEADER)], [self::FOUND => MenuTables::MENU_ID])
            ->join(
                [self::MENU => $this->table(MenuTables::MENU)],
                self::MENU . '.' . MenuTables::MENU_ID . ' = ' . self::HEADER . '.' . MenuTables::MENU_ID,
                [self::CODE => MenuTables::CODE]
            )
            ->joinLeft(
                [self::WRITTEN => $this->table(WrittenTable::NAME)],
                self::WRITTEN . '.' . WrittenTable::MENU_ID . ' = ' . self::HEADER . '.' . MenuTables::MENU_ID
                . ' AND ' . self::WRITTEN . '.' . WrittenTable::STORE_ID . ' = ' . self::HEADER . '.'
                . MenuTables::STORE_ID,
                $this->headColumns()
            )
            ->where(self::HEADER . '.' . MenuTables::STORE_ID . ' = ?', $storeId);

        return $this->found($select, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function ofCode(string $code, int $storeId): ?array
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from(
                [self::MENU => $this->table(MenuTables::MENU)],
                [self::FOUND => MenuTables::MENU_ID, self::CODE => MenuTables::CODE]
            )
            ->joinLeft(
                [self::WRITTEN => $this->table(WrittenTable::NAME)],
                self::WRITTEN . '.' . WrittenTable::MENU_ID . ' = ' . self::MENU . '.' . MenuTables::MENU_ID
                . ' AND ' . $connection->quoteInto(self::WRITTEN . '.' . WrittenTable::STORE_ID . ' = ?', $storeId),
                $this->headColumns()
            )
            ->where(self::MENU . '.' . MenuTables::CODE . ' = ?', $code);

        return $this->found($select, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function document(int $menuId, int $storeId): ?string
    {
        $select = $this->connection()->select()
            ->from($this->table(WrittenTable::NAME), [WrittenTable::DOCUMENT])
            ->where(WrittenTable::MENU_ID . ' = ?', $menuId)
            ->where(WrittenTable::STORE_ID . ' = ?', $storeId);
        $row = $this->connection()->fetchRow($select);

        return is_array($row) ? $this->values->textOrNull($row, WrittenTable::DOCUMENT) : null;
    }

    /**
     * @inheritDoc
     *
     * @throws \JsonException When a display rule cannot be encoded
     */
    public function save(
        WrittenHeadInterface $head,
        string $document,
        array $ruleDates,
        ?string $nextChangeAt,
        string $writtenAt,
        array $source
    ): void {
        $written = [
            ...$this->heads->columns($head, $source),
            WrittenTable::DOCUMENT => $document,
            WrittenTable::RULE_DATES => json_encode($ruleDates, JSON_THROW_ON_ERROR),
            WrittenTable::NEXT_CHANGE_AT => $nextChangeAt,
            WrittenTable::WRITTEN_AT => $writtenAt,
        ];
        $this->connection()->insertOnDuplicate(
            $this->table(WrittenTable::NAME),
            [WrittenTable::MENU_ID => $head->getMenuId(), WrittenTable::STORE_ID => $head->getStoreId()] + $written,
            array_keys($written)
        );
    }

    /**
     * @inheritDoc
     */
    public function touch(WrittenHeadInterface $head, ?string $nextChangeAt, string $writtenAt, array $source): void
    {
        $this->update($head->getMenuId(), $head->getStoreId(), [
            WrittenTable::FLAGS => $this->heads->flags($head, $source),
            WrittenTable::NEXT_CHANGE_AT => $nextChangeAt,
            WrittenTable::WRITTEN_AT => $writtenAt,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function markChecked(int $menuId, int $storeId, string $day): void
    {
        $this->update($menuId, $storeId, [WrittenTable::CHECKED_ON => $day]);
    }

    /**
     * @inheritDoc
     */
    public function delete(int $menuId, int $storeId): bool
    {
        return $this->connection()->delete($this->table(WrittenTable::NAME), [
            WrittenTable::MENU_ID . ' = ?' => $menuId,
            WrittenTable::STORE_ID . ' = ?' => $storeId,
        ]) > 0;
    }

    /**
     * @inheritDoc
     */
    public function storeIdsOf(int $menuId): array
    {
        $select = $this->connection()->select()
            ->from($this->table(WrittenTable::NAME), [WrittenTable::STORE_ID])
            ->where(WrittenTable::MENU_ID . ' = ?', $menuId)
            ->order(WrittenTable::STORE_ID);

        return $this->values->ints($this->connection()->fetchCol($select));
    }

    /**
     * @inheritDoc
     */
    public function pairs(): array
    {
        $connection = $this->connection();
        $columns = [WrittenTable::MENU_ID, WrittenTable::STORE_ID];
        $select = $connection->select();
        $select->union(
            [
                $connection->select()->from($this->table(WrittenTable::NAME), $columns),
                $connection->select()->from($this->table(MenuTables::HEADER), $columns),
            ],
            Select::SQL_UNION
        );
        $select->order([WrittenTable::MENU_ID, WrittenTable::STORE_ID]);
        $pairs = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (is_array($row)) {
                $pairs[$this->values->int($row, WrittenTable::MENU_ID)][]
                    = $this->values->int($row, WrittenTable::STORE_ID);
            }
        }

        return $pairs;
    }

    /**
     * @inheritDoc
     *
     * One query: the rows whose next change has come, and the rows with days of display rules whose last check is
     * missing or before the day of their store view, the store views grouped by the day they are on.
     */
    public function due(string $now, array $today): array
    {
        $connection = $this->connection();
        $byDay = [];
        foreach ($today as $storeId => $day) {
            $byDay[$day][] = $storeId;
        }
        $checkDue = [WrittenTable::CHECKED_ON . ' IS NULL'];
        foreach ($byDay as $day => $storeIds) {
            $checkDue[] = '(' . $connection->quoteInto(WrittenTable::STORE_ID . ' IN (?)', $storeIds)
                . ' AND ' . $connection->quoteInto(WrittenTable::CHECKED_ON . ' < ?', (string)$day) . ')';
        }
        $select = $connection->select()
            ->from($this->table(WrittenTable::NAME), [
                WrittenTable::MENU_ID,
                WrittenTable::STORE_ID,
                WrittenTable::NEXT_CHANGE_AT,
                WrittenTable::RULE_DATES,
                WrittenTable::CHECKED_ON,
            ])
            ->where(WrittenTable::NEXT_CHANGE_AT . ' <= ?', $now)
            ->orWhere(
                $connection->quoteInto(WrittenTable::RULE_DATES . ' <> ?', self::NO_DAYS)
                . ' AND (' . implode(' OR ', $checkDue) . ')'
            )
            ->order([WrittenTable::MENU_ID, WrittenTable::STORE_ID]);
        $due = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $nextChangeAt = $this->values->textOrNull($row, WrittenTable::NEXT_CHANGE_AT);
            $due[] = [
                'menuId' => $this->values->int($row, WrittenTable::MENU_ID),
                'storeId' => $this->values->int($row, WrittenTable::STORE_ID),
                'switchDue' => $nextChangeAt !== null && $nextChangeAt <= $now,
                'ruleDates' => $this->days($this->values->textOrNull($row, WrittenTable::RULE_DATES)),
                'checkedOn' => $this->values->textOrNull($row, WrittenTable::CHECKED_ON),
            ];
        }

        return $due;
    }

    /**
     * The days a stored list of days of display rules holds
     *
     * @param string|null $stored JSON
     * @return list<string> `Y-m-d`
     */
    private function days(?string $stored): array
    {
        try {
            $days = json_decode($stored ?? self::NO_DAYS, true, 2, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        return is_array($days) ? array_values(array_filter($days, 'is_string')) : [];
    }

    /**
     * The menu a query found, with the head of its written menu when it has one
     *
     * @param Select $select
     * @param int $storeId
     * @return array{int, WrittenHeadInterface|null}|null
     */
    private function found(Select $select, int $storeId): ?array
    {
        $row = $this->connection()->fetchRow($select);
        if (!is_array($row)) {
            return null;
        }
        $menuId = $this->values->int($row, self::FOUND);
        $head = $this->values->textOrNull($row, WrittenTable::REVISION) === null
            ? null
            : $this->heads->head($row, $menuId, $storeId, $this->values->text($row, self::CODE));

        return [$menuId, $head];
    }

    /**
     * Update columns of one written menu
     *
     * @param int $menuId
     * @param int $storeId
     * @param array<string,string|null> $columns
     * @return void
     */
    private function update(int $menuId, int $storeId, array $columns): void
    {
        $this->connection()->update($this->table(WrittenTable::NAME), $columns, [
            WrittenTable::MENU_ID . ' = ?' => $menuId,
            WrittenTable::STORE_ID . ' = ?' => $storeId,
        ]);
    }

    /**
     * The columns of the written table a head is read from
     *
     * @return array<string, string>
     */
    private function headColumns(): array
    {
        $columns = [];
        foreach ([
            WrittenTable::REVISION,
            WrittenTable::BAR_HASH,
            WrittenTable::SUBMENUS_HASH,
            WrittenTable::STYLES_HASH,
            WrittenTable::RULES,
            WrittenTable::FLAGS,
        ] as $column) {
            $columns[$column] = $column;
        }

        return $columns;
    }

    /**
     * A table's name with the installation's prefix
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }

    /**
     * The default connection
     *
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return $this->resource->getConnection();
    }
}
