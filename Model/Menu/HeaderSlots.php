<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;

/**
 * Reads and writes the header slots on the default connection, one row per store view
 *
 * The store view is the table's primary key, so a header never shows two menus.
 */
class HeaderSlots implements HeaderPlacementInterface, HeaderSlotsInterface
{
    /**
     * @param ResourceConnection $resource
     * @param RowValues $values
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly RowValues $values
    ) {
    }

    /**
     * @inheritDoc
     */
    public function menuIdOf(int $storeId): ?int
    {
        $select = $this->connection()->select()
            ->from($this->table(), [MenuTables::MENU_ID])
            ->where(MenuTables::STORE_ID . ' = ?', $storeId);
        $menuId = $this->connection()->fetchOne($select);

        return is_numeric($menuId) ? (int)$menuId : null;
    }

    /**
     * @inheritDoc
     */
    public function storeIdsOf(int $menuId): array
    {
        $select = $this->connection()->select()
            ->from($this->table(), [MenuTables::STORE_ID])
            ->where(MenuTables::MENU_ID . ' = ?', $menuId)
            ->order(MenuTables::STORE_ID);

        return $this->storeIds($select);
    }

    /**
     * @inheritDoc
     */
    public function assign(int $menuId, array $storeIds): array
    {
        $storeIds = $this->distinct($storeIds);
        if ($storeIds === []) {
            return [];
        }
        $shown = array_flip($this->storeIdsOfAmong($menuId, $storeIds));
        $changed = array_values(array_filter(
            $storeIds,
            static fn (int $storeId): bool => !isset($shown[$storeId])
        ));
        if ($changed !== []) {
            $this->connection()->insertOnDuplicate(
                $this->table(),
                array_map(
                    static fn (int $storeId): array => [
                        MenuTables::STORE_ID => $storeId,
                        MenuTables::MENU_ID => $menuId,
                    ],
                    $changed
                ),
                [MenuTables::MENU_ID]
            );
        }

        return $changed;
    }

    /**
     * @inheritDoc
     */
    public function free(int $menuId, array $storeIds): array
    {
        $storeIds = $this->distinct($storeIds);
        if ($storeIds === []) {
            return [];
        }
        $freed = $this->storeIdsOfAmong($menuId, $storeIds);
        if ($freed !== []) {
            $this->connection()->delete($this->table(), [
                MenuTables::MENU_ID . ' = ?' => $menuId,
                MenuTables::STORE_ID . ' IN (?)' => $freed,
            ]);
        }

        return $freed;
    }

    /**
     * The store views among some whose header shows a menu
     *
     * @param int $menuId
     * @param list<int> $storeIds
     * @return list<int> In ascending order
     */
    private function storeIdsOfAmong(int $menuId, array $storeIds): array
    {
        $select = $this->connection()->select()
            ->from($this->table(), [MenuTables::STORE_ID])
            ->where(MenuTables::MENU_ID . ' = ?', $menuId)
            ->where(MenuTables::STORE_ID . ' IN (?)', $storeIds)
            ->order(MenuTables::STORE_ID);

        return $this->storeIds($select);
    }

    /**
     * The store view ids a query answers
     *
     * @param Select $select
     * @return list<int>
     */
    private function storeIds(Select $select): array
    {
        $storeIds = [];
        foreach ($this->connection()->fetchAll($select) as $row) {
            if (is_array($row)) {
                $storeIds[] = $this->values->int($row, MenuTables::STORE_ID);
            }
        }

        return $storeIds;
    }

    /**
     * Store view ids once each, in ascending order
     *
     * @param list<int> $storeIds
     * @return list<int>
     */
    private function distinct(array $storeIds): array
    {
        $storeIds = array_values(array_unique($storeIds));
        sort($storeIds);

        return $storeIds;
    }

    /**
     * The header table's name with the installation's prefix
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resource->getTableName(MenuTables::HEADER);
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
