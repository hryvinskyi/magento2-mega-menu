<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Magento\Framework\App\ResourceConnection;

/**
 * One flag per applied publication on the placement's own connection.
 * The conditional update of the version admits one insert, even if a stale scan finds the version twice.
 */
class PublicationOutbox implements PublicationOutboxInterface
{
    private const PREFIX = 'hryvinskyi.megamenu.published.';
    private const TABLE = 'flag';

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @inheritDoc
     */
    public function record(int $versionId, int $menuId, array $storeIds): void
    {
        $this->resource->getConnection()->insert($this->resource->getTableName(self::TABLE), [
            'flag_code' => self::PREFIX . $versionId,
            'flag_data' => json_encode(['menuId' => $menuId, 'storeIds' => $storeIds], JSON_THROW_ON_ERROR),
        ]);
    }

    /**
     * @inheritDoc
     */
    public function pending(): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName(self::TABLE), ['flag_code', 'flag_data'])
            ->where('flag_code LIKE ?', self::PREFIX . '%')
            ->order('flag_id');
        $pending = [];
        foreach ($connection->fetchPairs($select) as $code => $data) {
            $versionId = (int)substr((string)$code, strlen(self::PREFIX));
            $message = is_string($data) ? json_decode($data, true, 512, JSON_THROW_ON_ERROR) : null;
            if (!is_array($message) || !is_int($message['menuId'] ?? null)
                || !is_array($message['storeIds'] ?? null)
                || !array_is_list($message['storeIds'])
                || array_filter($message['storeIds'], is_int(...)) !== $message['storeIds']
            ) {
                throw new \UnexpectedValueException(sprintf('Invalid publication announcement for %d.', $versionId));
            }
            $pending[$versionId] = ['menuId' => $message['menuId'], 'storeIds' => $message['storeIds']];
        }

        return $pending;
    }

    /**
     * @inheritDoc
     */
    public function acknowledge(int $versionId): void
    {
        $this->resource->getConnection()->delete(
            $this->resource->getTableName(self::TABLE),
            ['flag_code = ?' => self::PREFIX . $versionId]
        );
    }
}
