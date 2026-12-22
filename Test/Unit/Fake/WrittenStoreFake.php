<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Written\CheckedDaysInterface;
use Hryvinskyi\MegaMenu\Model\Written\DueWrittenMenusInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenDocumentsInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenHeadsInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenPlacesInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenStorageInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;

/**
 * The written menus kept in memory, with the header slots and the menus' identifiers a test gives it
 */
class WrittenStoreFake implements
    WrittenHeadsInterface,
    WrittenDocumentsInterface,
    WrittenStorageInterface,
    WrittenPlacesInterface,
    DueWrittenMenusInterface,
    CheckedDaysInterface
{
    /**
     * @var array<string, array{head: WrittenHeadInterface, document: string, ruleDates: list<string>,
     *     nextChangeAt: string|null, writtenAt: string, checkedOn: string|null}>
     */
    public array $rows = [];

    /**
     * @var array<int, int> store view → the menu its header shows
     */
    public array $headers = [];

    /**
     * @var array<int, string> menu → its identifier
     */
    public array $codes = [];

    /**
     * @var list<int> store views whose written menu cannot be saved: saving one throws
     */
    public array $failingStoreIds = [];

    /**
     * @var list<string> what was read or written, in order: `head m:s`, `save m:s`, `touch m:s`, `delete m:s`,
     *     `check m:s`, `due`
     */
    public array $calls = [];

    public function head(int $menuId, int $storeId): ?WrittenHeadInterface
    {
        $this->calls[] = 'head ' . self::key($menuId, $storeId);

        return $this->rows[self::key($menuId, $storeId)]['head'] ?? null;
    }

    public function headerOf(int $storeId): ?array
    {
        $menuId = $this->headers[$storeId] ?? null;

        return $menuId === null ? null : [$menuId, $this->rows[self::key($menuId, $storeId)]['head'] ?? null];
    }

    public function ofCode(string $code, int $storeId): ?array
    {
        $menuId = array_search($code, $this->codes, true);

        return $menuId === false ? null : [$menuId, $this->rows[self::key($menuId, $storeId)]['head'] ?? null];
    }

    public function document(int $menuId, int $storeId): ?string
    {
        return $this->rows[self::key($menuId, $storeId)]['document'] ?? null;
    }

    public function save(
        WrittenHeadInterface $head,
        string $document,
        array $ruleDates,
        ?string $nextChangeAt,
        string $writtenAt,
        array $source = ['regular' => 1, 'effective' => 1, 'revision' => 1]
    ): void {
        $key = self::key($head->getMenuId(), $head->getStoreId());
        $this->calls[] = 'save ' . $key;
        if (in_array($head->getStoreId(), $this->failingStoreIds, true)) {
            throw new \RuntimeException('The written menu of ' . $key . ' could not be saved.');
        }
        $this->rows[$key] = [
            'head' => $head,
            'document' => $document,
            'ruleDates' => $ruleDates,
            'nextChangeAt' => $nextChangeAt,
            'writtenAt' => $writtenAt,
            'checkedOn' => $this->rows[$key]['checkedOn'] ?? null,
        ];
    }

    public function touch(WrittenHeadInterface $head, ?string $nextChangeAt, string $writtenAt, array $source): void
    {
        $key = self::key($head->getMenuId(), $head->getStoreId());
        $this->calls[] = 'touch ' . $key;
        if (isset($this->rows[$key])) {
            $this->rows[$key]['nextChangeAt'] = $nextChangeAt;
            $this->rows[$key]['writtenAt'] = $writtenAt;
        }
    }

    public function markChecked(int $menuId, int $storeId, string $day): void
    {
        $key = self::key($menuId, $storeId);
        $this->calls[] = 'check ' . $key;
        if (isset($this->rows[$key])) {
            $this->rows[$key]['checkedOn'] = $day;
        }
    }

    public function delete(int $menuId, int $storeId): bool
    {
        $key = self::key($menuId, $storeId);
        $this->calls[] = 'delete ' . $key;
        $had = isset($this->rows[$key]);
        unset($this->rows[$key]);

        return $had;
    }

    public function storeIdsOf(int $menuId): array
    {
        $storeIds = [];
        foreach ($this->rows as $row) {
            if ($row['head']->getMenuId() === $menuId) {
                $storeIds[] = $row['head']->getStoreId();
            }
        }
        sort($storeIds);

        return $storeIds;
    }

    public function pairs(): array
    {
        $pairs = [];
        foreach ($this->rows as $row) {
            $pairs[$row['head']->getMenuId()][] = $row['head']->getStoreId();
        }
        foreach ($this->headers as $storeId => $menuId) {
            $pairs[$menuId][] = $storeId;
        }

        return array_map(static function (array $storeIds): array {
            $storeIds = array_values(array_unique($storeIds));
            sort($storeIds);

            return $storeIds;
        }, $pairs);
    }

    public function due(string $now, array $today): array
    {
        $this->calls[] = 'due';
        $due = [];
        foreach ($this->rows as $row) {
            $storeId = $row['head']->getStoreId();
            $switchDue = $row['nextChangeAt'] !== null && $row['nextChangeAt'] <= $now;
            $checkDue = $row['ruleDates'] !== []
                && ($row['checkedOn'] === null
                    || (isset($today[$storeId]) && $row['checkedOn'] < $today[$storeId]));
            if ($switchDue || $checkDue) {
                $due[] = [
                    'menuId' => $row['head']->getMenuId(),
                    'storeId' => $storeId,
                    'switchDue' => $switchDue,
                    'ruleDates' => $row['ruleDates'],
                    'checkedOn' => $row['checkedOn'],
                ];
            }
        }

        return $due;
    }

    private static function key(int $menuId, int $storeId): string
    {
        return $menuId . ':' . $storeId;
    }
}
