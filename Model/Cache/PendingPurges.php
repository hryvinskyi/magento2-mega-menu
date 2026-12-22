<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Cache;

use Magento\Framework\App\ResourceConnection;

/**
 * One flag per failed purge, independent of the menu's current hashes and retained versions.
 */
class PendingPurges implements PendingPurgesInterface
{
    private const PREFIX = 'hryvinskyi.megamenu.purge.';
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
    public function record(array $tags): void
    {
        $this->resource->getConnection()->insert($this->resource->getTableName(self::TABLE), [
            'flag_code' => self::PREFIX . bin2hex(random_bytes(16)),
            'flag_data' => json_encode($tags, JSON_THROW_ON_ERROR),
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
            $tags = is_string($data) ? json_decode($data, true, 512, JSON_THROW_ON_ERROR) : null;
            if (!is_array($tags) || !array_is_list($tags) || array_filter($tags, is_string(...)) !== $tags) {
                throw new \UnexpectedValueException(sprintf('Invalid cache tags for purge %s.', $code));
            }
            $pending[substr((string)$code, strlen(self::PREFIX))] = $tags;
        }

        return $pending;
    }

    /**
     * @inheritDoc
     */
    public function acknowledge(string $id): void
    {
        $this->resource->getConnection()->delete(
            $this->resource->getTableName(self::TABLE),
            ['flag_code = ?' => self::PREFIX . $id]
        );
    }
}
