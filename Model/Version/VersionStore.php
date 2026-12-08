<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenu\Model\Menu\MenuFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Storage\LastInsertedId;
use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;

/**
 * The version table on the default connection
 */
class VersionStore implements
    DraftStoreInterface,
    RegularStoreInterface,
    CampaignStoreInterface,
    VersionLookupInterface
{
    public const TABLE = 'hryvinskyi_mega_menu_version';
    private const VERSION_ID = 'version_id';
    private const MENU_ID = 'menu_id';
    private const KIND = 'kind';
    private const NUMBER = 'number';
    private const NAME = 'name';
    private const TREE = 'tree';
    private const CHANGES = 'changes';
    private const LIVE_FROM = 'live_from';
    private const STARTS_AT = 'starts_at';
    private const ENDS_AT = 'ends_at';
    private const SAVED_AT = 'saved_at';
    private const SAVED_BY = 'saved_by';
    private const NOTE = 'note';
    private const REVISION = 'revision';

    /**
     * @param ResourceConnection $resource
     * @param MenuFactoryInterface $factory
     * @param RowValues $values
     * @param LastInsertedId $insertedId
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly MenuFactoryInterface $factory,
        private readonly RowValues $values,
        private readonly LastInsertedId $insertedId
    ) {
    }

    /**
     * @inheritDoc
     */
    public function find(int $versionId): ?VersionInterface
    {
        return $this->first($this->select()->where(self::VERSION_ID . ' = ?', $versionId));
    }

    /**
     * @inheritDoc
     */
    public function draftOf(int $menuId): ?VersionInterface
    {
        return $this->first($this->ofKind($menuId, VersionInterface::KIND_DRAFT)->order(self::VERSION_ID));
    }

    /**
     * @inheritDoc
     */
    public function insertDraft(int $menuId, string $tree, string $savedAt, string $actor): int
    {
        return $this->insert([
            self::MENU_ID => $menuId,
            self::KIND => VersionInterface::KIND_DRAFT,
            self::TREE => $tree,
            self::SAVED_AT => $savedAt,
            self::SAVED_BY => $actor,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function replaceDraft(
        int $menuId,
        string $tree,
        string $savedAt,
        string $actor,
        int $revision
    ): void {
        $this->connection()->update(
            $this->table(),
            [
                self::TREE => $tree,
                self::SAVED_AT => $savedAt,
                self::SAVED_BY => $actor,
                self::REVISION => $revision,
            ],
            [self::MENU_ID . ' = ?' => $menuId, self::KIND . ' = ?' => VersionInterface::KIND_DRAFT]
        );
    }

    /**
     * @inheritDoc
     */
    public function insertRegular(
        int $menuId,
        int $number,
        string $tree,
        string $liveFrom,
        string $savedAt,
        string $actor,
        string $note
    ): int {
        return $this->insert([
            self::MENU_ID => $menuId,
            self::KIND => VersionInterface::KIND_REGULAR,
            self::NUMBER => $number,
            self::TREE => $tree,
            self::LIVE_FROM => $liveFrom,
            self::SAVED_AT => $savedAt,
            self::SAVED_BY => $actor,
            self::NOTE => $note,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function regularsOf(int $menuId): array
    {
        return $this->all($this->ofKind($menuId, VersionInterface::KIND_REGULAR)->order(self::NUMBER));
    }

    /**
     * @inheritDoc
     */
    public function insertCampaign(
        int $menuId,
        string $name,
        string $changes,
        string $startsAt,
        string $endsAt,
        string $savedAt,
        string $actor
    ): int {
        return $this->insert([
            self::MENU_ID => $menuId,
            self::KIND => VersionInterface::KIND_CAMPAIGN,
            self::NAME => $name,
            self::CHANGES => $changes,
            self::STARTS_AT => $startsAt,
            self::ENDS_AT => $endsAt,
            self::SAVED_AT => $savedAt,
            self::SAVED_BY => $actor,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function updateCampaign(
        int $versionId,
        string $name,
        string $changes,
        string $startsAt,
        string $endsAt,
        string $savedAt,
        string $actor
    ): void {
        $this->connection()->update(
            $this->table(),
            [
                self::NAME => $name,
                self::CHANGES => $changes,
                self::STARTS_AT => $startsAt,
                self::ENDS_AT => $endsAt,
                self::SAVED_AT => $savedAt,
                self::SAVED_BY => $actor,
            ],
            [self::VERSION_ID . ' = ?' => $versionId, self::KIND . ' = ?' => VersionInterface::KIND_CAMPAIGN]
        );
    }

    /**
     * @inheritDoc
     */
    public function deleteCampaign(int $versionId): void
    {
        $this->connection()->delete(
            $this->table(),
            [self::VERSION_ID . ' = ?' => $versionId, self::KIND . ' = ?' => VersionInterface::KIND_CAMPAIGN]
        );
    }

    /**
     * @inheritDoc
     */
    public function deleteByIds(array $versionIds): void
    {
        if ($versionIds === []) {
            return;
        }
        $this->connection()->delete($this->table(), [self::VERSION_ID . ' IN (?)' => $versionIds]);
    }

    /**
     * @inheritDoc
     */
    public function listOf(int $menuId): array
    {
        return $this->all(
            $this->select()
                ->where(self::MENU_ID . ' = ?', $menuId)
                ->order([self::SAVED_AT . ' ' . Select::SQL_DESC, self::VERSION_ID . ' ' . Select::SQL_DESC])
        );
    }

    /**
     * Insert a row and answer its id
     *
     * @param array<string,int|string> $row
     * @return int
     */
    private function insert(array $row): int
    {
        $connection = $this->connection();
        $connection->insert($this->table(), $row);

        return $this->insertedId->of($connection);
    }

    /**
     * The versions of one kind of a menu
     *
     * @param int $menuId
     * @param string $kind
     * @return Select
     */
    private function ofKind(int $menuId, string $kind): Select
    {
        return $this->select()->where(self::MENU_ID . ' = ?', $menuId)->where(self::KIND . ' = ?', $kind);
    }

    /**
     * The first version a query finds
     *
     * @param Select $select
     * @return VersionInterface|null
     */
    private function first(Select $select): ?VersionInterface
    {
        $versions = $this->all($select->limit(1));

        return $versions[0] ?? null;
    }

    /**
     * Every version a query finds, in its order
     *
     * @param Select $select
     * @return list<VersionInterface>
     */
    private function all(Select $select): array
    {
        $versions = [];
        foreach ($this->connection()->fetchAll($select) as $row) {
            if (is_array($row)) {
                $versions[] = $this->version($row);
            }
        }

        return $versions;
    }

    /**
     * The version a row holds
     *
     * @param array<array-key,mixed> $row
     * @return VersionInterface
     */
    private function version(array $row): VersionInterface
    {
        return $this->factory->version(
            $this->values->int($row, self::VERSION_ID),
            $this->values->int($row, self::MENU_ID),
            $this->values->text($row, self::KIND),
            $this->values->intOrNull($row, self::NUMBER),
            $this->values->text($row, self::NAME),
            $this->values->textOrNull($row, self::TREE),
            $this->values->textOrNull($row, self::CHANGES),
            $this->values->textOrNull($row, self::LIVE_FROM),
            $this->values->textOrNull($row, self::STARTS_AT),
            $this->values->textOrNull($row, self::ENDS_AT),
            $this->values->text($row, self::SAVED_AT),
            $this->values->text($row, self::SAVED_BY),
            $this->values->text($row, self::NOTE),
            $this->values->int($row, self::REVISION)
        );
    }

    /**
     * A query over every column of the table
     *
     * @return Select
     */
    private function select(): Select
    {
        return $this->connection()->select()->from($this->table());
    }

    /**
     * The version table's name with the installation's prefix
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resource->getTableName(self::TABLE);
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
