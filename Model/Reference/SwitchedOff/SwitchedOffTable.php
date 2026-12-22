<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference\SwitchedOff;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenuApi\Api\Reference\SwitchedOffInterface;
use Magento\Framework\App\ResourceConnection;

/**
 * The moments things of the shop were switched off, one for each store view a thing was switched off in; a moment of
 * the store view itself is told before the one of every store view
 */
class SwitchedOffTable implements SwitchedOffInterface, SwitchedOffRecordInterface
{
    private const TABLE = 'hryvinskyi_mega_menu_switched_off';
    private const KIND = 'kind';
    private const REFERENCE = 'reference';
    private const STORE = 'store_id';
    private const SINCE = 'switched_off_at';
    private const EVERY_STORE_VIEW = 0;
    private const INSTANT = 'Y-m-d H:i:s';

    /**
     * @param ResourceConnection $resource
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function since(string $kind, string $reference, int $storeId): ?string
    {
        $connection = $this->resource->getConnection();
        $since = (string)$connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName(self::TABLE), [self::SINCE])
                ->where(self::KIND . ' = ?', $kind)
                ->where(self::REFERENCE . ' = ?', $reference)
                ->where(self::STORE . ' IN (?)', [self::EVERY_STORE_VIEW, $storeId])
                ->order(self::STORE . ' DESC')
                ->limit(1)
        );

        return $since === '' ? null : $since;
    }

    /**
     * @inheritDoc
     */
    public function note(string $kind, string $reference, array $storeIds): void
    {
        if ($storeIds === []) {
            return;
        }
        $now = $this->clock->now()->format(self::INSTANT);
        $this->resource->getConnection()->insertOnDuplicate(
            $this->resource->getTableName(self::TABLE),
            array_map(static fn (int $storeId): array => [
                self::KIND => $kind,
                self::REFERENCE => $reference,
                self::STORE => $storeId,
                self::SINCE => $now,
            ], $storeIds),
            [self::SINCE]
        );
    }

    /**
     * @inheritDoc
     */
    public function forget(string $kind, string $reference, array $storeIds): void
    {
        if ($storeIds === []) {
            return;
        }
        $this->resource->getConnection()->delete($this->resource->getTableName(self::TABLE), [
            self::KIND . ' = ?' => $kind,
            self::REFERENCE . ' = ?' => $reference,
            self::STORE . ' IN (?)' => $storeIds,
        ]);
    }
}
