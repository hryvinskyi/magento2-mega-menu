<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Magento\Framework\App\ResourceConnection;

/**
 * Keeps the checks of addresses in their table on the default connection, one row per address under the SHA-256 of
 * the address, so an address of any length is found through a short key
 */
class AddressCheckTable implements AddressCheckStoreInterface
{
    private const TABLE = 'hryvinskyi_mega_menu_address_check';
    private const HASH = 'url_hash';
    private const URL = 'url';
    private const CHECKED_AT = 'checked_at';
    private const STATUS_CODE = 'status_code';
    private const OUTCOME = 'outcome';

    /**
     * How many addresses one statement reads
     */
    private const CHUNK = 500;

    /**
     * @param ResourceConnection $resource
     * @param RowValues $values
     * @param AddressValueFactoryInterface $checks
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly RowValues $values,
        private readonly AddressValueFactoryInterface $checks
    ) {
    }

    /**
     * @inheritDoc
     */
    public function checksOf(array $urls): array
    {
        $connection = $this->resource->getConnection();
        $wanted = array_flip($urls);
        $found = [];
        foreach (array_chunk(array_map($this->hashOf(...), $urls), self::CHUNK) as $hashes) {
            $select = $connection->select()
                ->from($this->table(), [self::URL, self::CHECKED_AT, self::STATUS_CODE, self::OUTCOME])
                ->where(self::HASH . ' IN (?)', $hashes);
            foreach ($connection->fetchAll($select) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $outcome = AddressOutcome::tryFrom($this->values->text($row, self::OUTCOME));
                $url = $this->values->text($row, self::URL);
                if ($outcome !== null && isset($wanted[$url])) {
                    $found[$url] = $this->checks->check(
                        $url,
                        $this->values->text($row, self::CHECKED_AT),
                        $outcome,
                        $this->values->intOrNull($row, self::STATUS_CODE)
                    );
                }
            }
        }

        return $found;
    }

    /**
     * @inheritDoc
     */
    public function record(string $url, AddressAnswer $answer, string $checkedAt): void
    {
        $this->resource->getConnection()->insertOnDuplicate(
            $this->table(),
            [
                self::HASH => $this->hashOf($url),
                self::URL => $url,
                self::CHECKED_AT => $checkedAt,
                self::STATUS_CODE => $answer->getStatusCode(),
                self::OUTCOME => $answer->getOutcome()->value,
            ],
            [self::URL, self::CHECKED_AT, self::STATUS_CODE, self::OUTCOME]
        );
    }

    /**
     * @inheritDoc
     */
    public function keepOnly(array $urls): void
    {
        $connection = $this->resource->getConnection();
        $connection->delete(
            $this->table(),
            $urls === [] ? '' : $connection->quoteInto(self::HASH . ' NOT IN (?)', array_map($this->hashOf(...), $urls))
        );
    }

    /**
     * The key of an address
     *
     * @param string $url
     * @return string
     */
    private function hashOf(string $url): string
    {
        return hash('sha256', $url);
    }

    /**
     * @return string
     */
    private function table(): string
    {
        return $this->resource->getTableName(self::TABLE);
    }
}
