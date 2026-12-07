<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Storage\LastInsertedId;
use Hryvinskyi\MegaMenu\Model\Version\DraftStoreInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\MenuRefusal;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Adapter\DuplicateException;

/**
 * Writes the menu tables on the default connection
 *
 * A menu's identifier is unique because the table's unique index says so: the menu's row is the first thing a new
 * menu writes, and the index's refusal becomes the refusal "identifier taken". Checking first and writing after
 * would let two creations of one identifier at the same moment both pass the check.
 */
class MenuStore implements
    MenuCreationInterface,
    MenuRenamingInterface,
    MenuPlacingInterface,
    MenuDeletionInterface,
    MenuLockInterface,
    MenuStampInterface,
    TakenCodesInterface
{
    private const INSTANT = 'Y-m-d H:i:s';

    /**
     * @param ResourceConnection $resource
     * @param DraftStoreInterface $versions
     * @param TreeParserInterface $parser
     * @param UtcClockInterface $clock
     * @param LastInsertedId $insertedId
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly DraftStoreInterface $versions,
        private readonly TreeParserInterface $parser,
        private readonly UtcClockInterface $clock,
        private readonly LastInsertedId $insertedId
    ) {
    }

    /**
     * @inheritDoc
     */
    public function insert(
        string $code,
        string $name,
        string $place,
        array $storeIds,
        MenuDesignInterface $design,
        TreeInterface $draft,
        string $actor
    ): int {
        $connection = $this->connection();
        $now = $this->now();
        $connection->beginTransaction();
        try {
            $connection->insert($this->table(MenuTables::MENU), [
                MenuTables::CODE => $code,
                MenuTables::NAME => $name,
                MenuTables::PLACE => $place,
                MenuTables::DESIGN => $this->designJson($design),
                MenuTables::UPDATED_AT => $now,
                MenuTables::UPDATED_BY => $actor,
            ]);
        } catch (DuplicateException $taken) {
            $connection->rollBack();
            throw new MenuRefusedException(
                __('Another menu has the identifier "%1".', $code),
                MenuRefusal::IdentifierTaken,
                $code,
                $taken
            );
        } catch (\Throwable $failure) {
            $connection->rollBack();
            throw $failure;
        }
        try {
            $menuId = $this->insertedId->of($connection);
            $this->insertStores($menuId, $storeIds);
            $this->versions->insertDraft($menuId, $this->parser->print($draft), $now, $actor);
            $connection->commit();
        } catch (\Throwable $failure) {
            $connection->rollBack();
            throw $failure;
        }

        return $menuId;
    }

    /**
     * @inheritDoc
     */
    public function rename(int $menuId, string $name, string $actor): void
    {
        $this->update($menuId, [MenuTables::NAME => $name], $actor);
    }

    /**
     * @inheritDoc
     */
    public function place(int $menuId, string $place, array $storeIds, string $actor): void
    {
        $connection = $this->connection();
        $connection->beginTransaction();
        try {
            $this->update($menuId, [MenuTables::PLACE => $place], $actor);
            $connection->delete($this->table(MenuTables::MENU_STORE), [MenuTables::MENU_ID . ' = ?' => $menuId]);
            $this->insertStores($menuId, $storeIds);
            $connection->commit();
        } catch (\Throwable $failure) {
            $connection->rollBack();
            throw $failure;
        }
    }

    /**
     * @inheritDoc
     */
    public function delete(int $menuId): void
    {
        $this->connection()->delete($this->table(MenuTables::MENU), [MenuTables::MENU_ID . ' = ?' => $menuId]);
    }

    /**
     * @inheritDoc
     */
    public function lock(int $menuId): bool
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from($this->table(MenuTables::MENU), [MenuTables::MENU_ID])
            ->where(MenuTables::MENU_ID . ' = ?', $menuId)
            ->forUpdate(true);

        return $connection->fetchCol($select) !== [];
    }

    /**
     * @inheritDoc
     */
    public function touch(int $menuId, string $actor): void
    {
        $this->update($menuId, [], $actor);
    }

    /**
     * @inheritDoc
     */
    public function isTaken(string $code): bool
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from($this->table(MenuTables::MENU), [MenuTables::CODE])
            ->where(MenuTables::CODE . ' = ?', $code)
            ->limit(1);

        return $connection->fetchCol($select) !== [];
    }

    /**
     * Change columns of a menu and record who changed it now
     *
     * @param int $menuId
     * @param array<string,string> $columns
     * @param string $actor
     * @return void
     */
    private function update(int $menuId, array $columns, string $actor): void
    {
        $this->connection()->update(
            $this->table(MenuTables::MENU),
            $columns + [MenuTables::UPDATED_AT => $this->now(), MenuTables::UPDATED_BY => $actor],
            [MenuTables::MENU_ID . ' = ?' => $menuId]
        );
    }

    /**
     * Record the store views a menu serves
     *
     * @param int $menuId
     * @param list<int> $storeIds
     * @return void
     */
    private function insertStores(int $menuId, array $storeIds): void
    {
        $rows = array_map(
            static fn (int $storeId): array => [MenuTables::MENU_ID => $menuId, MenuTables::STORE_ID => $storeId],
            array_values(array_unique($storeIds))
        );
        if ($rows !== []) {
            $this->connection()->insertMultiple($this->table(MenuTables::MENU_STORE), $rows);
        }
    }

    /**
     * The stored form of a Design
     *
     * @param MenuDesignInterface $design
     * @return string
     */
    private function designJson(MenuDesignInterface $design): string
    {
        return json_encode($design->toArray(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * The current instant in UTC, as the tables keep it
     *
     * @return string
     */
    private function now(): string
    {
        return $this->clock->now()->format(self::INSTANT);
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
