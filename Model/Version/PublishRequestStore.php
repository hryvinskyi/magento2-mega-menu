<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Hryvinskyi\MegaMenuApi\Api\Data\Version\PublishRequestInterface;
use Magento\Framework\App\ResourceConnection;

/**
 * The table of requests to publish on the default connection
 */
class PublishRequestStore implements PublishRequestStoreInterface
{
    private const TABLE = 'hryvinskyi_mega_menu_publish_request';
    private const MENU_ID = 'menu_id';
    private const ASKED_BY = 'asked_by';
    private const ASKED_AT = 'asked_at';

    /**
     * @param ResourceConnection $resource
     * @param PublishRequestFactoryInterface $factory
     * @param RowValues $values
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly PublishRequestFactoryInterface $factory,
        private readonly RowValues $values
    ) {
    }

    /**
     * @inheritDoc
     */
    public function of(int $menuId): ?PublishRequestInterface
    {
        $connection = $this->resource->getConnection();
        $row = $connection->fetchRow(
            $connection->select()->from($this->table())->where(self::MENU_ID . ' = ?', $menuId)
        );

        return is_array($row) && $row !== []
            ? $this->factory->create(
                $this->values->text($row, self::ASKED_BY),
                $this->values->text($row, self::ASKED_AT)
            )
            : null;
    }

    /**
     * @inheritDoc
     */
    public function insert(int $menuId, string $askedBy, string $askedAt): void
    {
        $this->resource->getConnection()->insert(
            $this->table(),
            [self::MENU_ID => $menuId, self::ASKED_BY => $askedBy, self::ASKED_AT => $askedAt]
        );
    }

    /**
     * @inheritDoc
     */
    public function remove(int $menuId): void
    {
        $this->resource->getConnection()->delete($this->table(), [self::MENU_ID . ' = ?' => $menuId]);
    }

    /**
     * The table's name with the installation's prefix
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resource->getTableName(self::TABLE);
    }
}
