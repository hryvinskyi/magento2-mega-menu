<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Reads the menus from their tables on the default connection, each with the store views it serves
 */
class MenuRepository implements MenuRepositoryInterface
{
    /**
     * @param ResourceConnection $resource
     * @param MenuFactoryInterface $factory
     * @param MenuDesignReader $designs
     * @param RowValues $values
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly MenuFactoryInterface $factory,
        private readonly MenuDesignReader $designs,
        private readonly RowValues $values
    ) {
    }

    /**
     * @inheritDoc
     */
    public function get(int $menuId): MenuInterface
    {
        return $this->menus($this->select()->where(MenuTables::MENU_ID . ' = ?', $menuId))[0]
            ?? throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
    }

    /**
     * @inheritDoc
     */
    public function getByCode(string $code): MenuInterface
    {
        return $this->menus($this->select()->where(MenuTables::CODE . ' = ?', $code))[0]
            ?? throw new NoSuchEntityException(__('No menu has the identifier "%1".', $code));
    }

    /**
     * @inheritDoc
     */
    public function getList(): array
    {
        return $this->menus($this->select()->order([MenuTables::NAME, MenuTables::MENU_ID]));
    }

    /**
     * The menus a query finds, in its order
     *
     * @param Select $select
     * @return list<MenuInterface>
     * @throws InvalidDesignException When a stored Design no longer reads
     */
    private function menus(Select $select): array
    {
        $rows = [];
        foreach ($this->connection()->fetchAll($select) as $row) {
            if (is_array($row)) {
                $rows[] = $row;
            }
        }
        $storeIds = $this->storeIdsOf(array_map(
            fn (array $row): int => $this->values->int($row, MenuTables::MENU_ID),
            $rows
        ));

        return array_map(
            fn (array $row): MenuInterface => $this->factory->menu(
                $this->values->int($row, MenuTables::MENU_ID),
                $this->values->text($row, MenuTables::CODE),
                $this->values->text($row, MenuTables::NAME),
                $this->values->text($row, MenuTables::PLACE),
                $storeIds[$this->values->int($row, MenuTables::MENU_ID)] ?? [],
                $this->designs->readJson($this->values->textOrNull($row, MenuTables::DESIGN)),
                $this->values->text($row, MenuTables::UPDATED_AT),
                $this->values->text($row, MenuTables::UPDATED_BY)
            ),
            $rows
        );
    }

    /**
     * The store views each of some menus serves, in one query
     *
     * @param list<int> $menuIds
     * @return array<int, list<int>> By menu id, store views in ascending order
     */
    private function storeIdsOf(array $menuIds): array
    {
        if ($menuIds === []) {
            return [];
        }
        $select = $this->connection()->select()
            ->from($this->resource->getTableName(MenuTables::MENU_STORE), [MenuTables::MENU_ID, MenuTables::STORE_ID])
            ->where(MenuTables::MENU_ID . ' IN (?)', $menuIds)
            ->order(MenuTables::STORE_ID);
        $storeIds = [];
        foreach ($this->connection()->fetchAll($select) as $row) {
            if (is_array($row)) {
                $menuId = $this->values->int($row, MenuTables::MENU_ID);
                $storeIds[$menuId][] = $this->values->int($row, MenuTables::STORE_ID);
            }
        }

        return $storeIds;
    }

    /**
     * A query over every column of the menu table
     *
     * @return Select
     */
    private function select(): Select
    {
        return $this->connection()->select()->from($this->resource->getTableName(MenuTables::MENU));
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
