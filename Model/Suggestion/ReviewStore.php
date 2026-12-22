<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\DefaultStoreViewInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuTables;
use Hryvinskyi\MegaMenu\Model\Storage\Instant;
use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Hryvinskyi\MegaMenu\Model\Storage\TransactionInterface;
use Hryvinskyi\MegaMenu\Model\Version\VersionStore;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\WaitingSuggestionsInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * All mutations take the same menu lock as a draft save, before reading any version or review.
 *
 * @phpstan-import-type Job from ReviewData
 */
class ReviewStore implements WaitingSuggestionsInterface
{
    private const TABLE = 'hryvinskyi_mega_menu_ideas';

    /**
     * @param ResourceConnection $resource
     * @param TransactionInterface $transaction
     * @param MenuLockInterface $locks
     * @param ReviewData $data
     * @param RowValues $rows
     * @param UtcClockInterface $clock
     * @param DefaultStoreViewInterface $defaults
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly TransactionInterface $transaction,
        private readonly MenuLockInterface $locks,
        private readonly ReviewData $data,
        private readonly RowValues $rows,
        private readonly UtcClockInterface $clock,
        private readonly DefaultStoreViewInterface $defaults
    ) {
    }

    /**
     * Read and change a review inside the same transaction as its version.
     *
     * @template T
     * @param int $menu
     * @param int $store
     * @param callable(Job):T $work
     * @return T
     */
    public function locked(int $menu, int $store, callable $work): mixed
    {
        return $this->transaction->run(function () use ($menu, $store, $work) {
            if (!$this->locks->lock($menu)) {
                throw new NoSuchEntityException(__('No menu has the id %1.', $menu));
            }
            return $work($this->read($menu, $store));
        });
    }

    /**
     * Read the current store view review without claiming work.
     *
     * @param int $menu
     * @param int $store
     * @return Job
     */
    public function read(int $menu, int $store): array
    {
        $db = $this->resource->getConnection();
        $row = $db->fetchRow($db->select()->from($this->resource->getTableName(self::TABLE))
            ->where('menu_id = ?', $menu)->where('store_id = ?', $store));
        return $this->data->read($menu, $store, is_array($row) ? $row : []);
    }

    /**
     * Replace a review under the menu lock.
     *
     * @param Job $job
     * @param int $baseId
     * @return void
     */
    public function save(array $job, int $baseId): void
    {
        $this->resource->getConnection()->insertOnDuplicate($this->resource->getTableName(self::TABLE), [
            'menu_id' => $job['menu'], 'store_id' => $job['store'], 'generation' => $job['generation'],
            'revision' => $job['revision'], 'base_key' => $job['baseKey'], 'state' => $job['state'],
            'initial' => (int)$job['initial'], 'claim' => $job['claim'] ?: null,
            'lease_until' => $job['until'] ?: null, 'asked_at' => $job['askedAt'],
            'signals' => json_encode($job['signals'] + ['baseId' => $baseId], JSON_THROW_ON_ERROR),
            'pending' => json_encode($job['pending'], JSON_THROW_ON_ERROR),
            'decisions' => json_encode($job['decisions'], JSON_THROW_ON_ERROR),
        ]);
    }

    /**
     * Select a bounded set of queued or abandoned jobs.
     *
     * @return list<array{int,int}>
     */
    public function due(): array
    {
        $db = $this->resource->getConnection();
        $select = $db->select()->from($this->resource->getTableName(self::TABLE), ['menu_id', 'store_id'])
            ->where('state = ?', 'queued')
            ->orWhere("state = 'running' AND lease_until <= ?", $this->clock->now()->format(Instant::FORMAT))
            ->order(['generation ASC', 'menu_id ASC', 'store_id ASC'])->limit(10);
        $pairs = [];
        foreach ($db->fetchAll($select) as $row) {
            if (is_array($row)) {
                $pairs[] = [$this->rows->int($row, 'menu_id'), $this->rows->int($row, 'store_id')];
            }
        }
        return $pairs;
    }

    /**
     * Read active storefront IDs from the same source as the waiting count.
     *
     * @param non-empty-list<int> $ids
     * @return list<int>
     */
    public function active(array $ids): array
    {
        $db = $this->resource->getConnection();
        $select = $db->select()->from($this->resource->getTableName('store'), ['store_id'])
            ->where('store_id > 0 AND is_active = 1')->where('store_id IN (?)', $ids);
        return array_values(array_intersect($ids, $this->rows->ints($db->fetchCol($select))));
    }

    /**
     * Count the suggestions a review shows as waiting, without loading or parsing any tree.
     *
     * @param int|null $menu
     * @param int|null $storeId
     * @return int
     */
    public function waiting(?int $menu = null, ?int $storeId = null): int
    {
        $total = 0;
        foreach ($this->byStoreView() as $ofMenu => $views) {
            foreach ($views as $view => $count) {
                $total += in_array($menu, [null, $ofMenu], true) && in_array($storeId, [null, $view], true) ? $count : 0;
            }
        }

        return $total;
    }

    /**
     * @inheritDoc
     */
    public function byStoreView(): array
    {
        $select = $this->waitingRows(['i.menu_id', 'i.store_id', 'i.pending'])->where('JSON_LENGTH(i.pending) > 0');
        $counts = [];
        foreach ($this->resource->getConnection()->fetchAll($select) as $row) {
            $waiting = is_array($row) ? count($this->data->pending($row)) : 0;
            if ($waiting > 0) {
                $counts[$this->rows->int($row, 'menu_id')][$this->rows->int($row, 'store_id')] = $waiting;
            }
        }

        return $counts;
    }

    /**
     * Select the reviews whose suggestions still fit the menu and may be answered
     *
     * @param array<int|string,string> $columns
     * @return Select
     */
    private function waitingRows(array $columns): Select
    {
        $db = $this->resource->getConnection();
        $versions = $this->resource->getTableName(VersionStore::TABLE);
        $base = $db->select()->from(['r' => $versions], ['version_id'])
            ->where('r.menu_id = i.menu_id')->where('r.kind = ?', 'regular')
            ->where('r.live_from <= ?', $this->clock->now()->format(Instant::FORMAT))
            ->order(['r.live_from DESC', 'r.number DESC'])->limit(1);
        return $db->select()->from(['i' => $this->resource->getTableName(self::TABLE)], $columns)
            ->joinInner(
                ['d' => $versions],
                "d.menu_id = i.menu_id AND d.kind = 'draft' AND d.revision = i.revision",
                []
            )
            ->joinInner(
                ['s' => $this->resource->getTableName('store')],
                's.store_id = i.store_id AND s.store_id > 0 AND s.is_active = 1',
                []
            )
            ->where('i.state IN (?)', ['ready', 'failed'])
            ->where($this->eligibleView(), $this->defaults->defaultStoreId())
            ->where("JSON_EXTRACT(i.signals, '$.baseId') = COALESCE((" . $base . '), d.version_id)');
    }

    /**
     * Drafts without stored placement inherit the menu's views.
     *
     * MAX is null only when no assigned view exists. Disabled views still prevent default-view fallback.
     *
     * @return string
     */
    private function eligibleView(): string
    {
        $db = $this->resource->getConnection();
        $inherited = $db->select()->from(
            ['m' => $this->resource->getTableName(MenuTables::MENU_STORE)],
            ['MAX(m.store_id = i.store_id)']
        )->where('m.menu_id = i.menu_id');
        $assigned = $db->select()->from(
            ['v' => $this->resource->getTableName('store')],
            ['MAX(v.store_id = i.store_id)']
        )->where('v.store_id > 0')->where("JSON_CONTAINS(d.placement, JSON_ARRAY(v.store_id), '$.stores')");
        return "COALESCE(IF(d.placement IS NULL, ($inherited), ($assigned)), i.store_id = ?)";
    }
}
