<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Search;

use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;
use Magento\Framework\DB\Sql\ExpressionFactory;

/** The term is stored as bytes, so no collation merges two terms a reader can tell apart. */
class SearchTermTable implements SearchTermsInterface
{
    public const NAME = 'hryvinskyi_mega_menu_search_term';

    /** More terms than this tell nobody more about a menu, and every one of them is compared with every name. */
    private const MOST_TERMS = 500;

    /**
     * @param ResourceConnection $resource
     * @param RowValues $rows
     * @param ExpressionFactory $expressions
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly RowValues $rows,
        private readonly ExpressionFactory $expressions
    ) {
    }

    /**
     * @inheritDoc
     */
    public function add(int $storeId, string $day, string $term, int $categoryId): bool
    {
        return $this->resource->getConnection()->update(
            $this->resource->getTableName(self::NAME),
            ['searches' => $this->oneMore()],
            [
                'store_id = ?' => $storeId, 'search_day = ?' => $day,
                'category_id = ?' => $categoryId, 'term = ?' => $term,
            ]
        ) > 0;
    }

    /**
     * @inheritDoc
     */
    public function start(int $storeId, string $day, string $term, int $categoryId): void
    {
        $this->resource->getConnection()->insertOnDuplicate(
            $this->resource->getTableName(self::NAME),
            [
                'store_id' => $storeId, 'search_day' => $day,
                'category_id' => $categoryId, 'term' => $term, 'searches' => 1,
            ],
            ['searches' => $this->oneMore()]
        );
    }

    /**
     * @inheritDoc
     */
    public function rowsOn(int $storeId, string $day): int
    {
        $db = $this->resource->getConnection();
        $count = $db->fetchOne($this->window($storeId, $day, $day)->columns('COUNT(*)'));

        return is_numeric($count) ? (int)$count : 0;
    }

    /**
     * @inheritDoc
     */
    public function totals(int $storeId, string $from, string $to): array
    {
        $db = $this->resource->getConnection();
        $row = $db->fetchRow($this->window($storeId, $from, $to)->columns([
            'terms' => 'COUNT(DISTINCT term)', 'searches' => 'COALESCE(SUM(searches), 0)',
        ]));

        return is_array($row)
            ? ['terms' => $this->rows->int($row, 'terms'), 'searches' => $this->rows->int($row, 'searches')]
            : ['terms' => 0, 'searches' => 0];
    }

    /**
     * @inheritDoc
     */
    public function frequent(int $storeId, string $from, string $to, int $least): array
    {
        $db = $this->resource->getConnection();
        $query = $this->window($storeId, $from, $to);
        $query->columns(['term', 'total' => 'SUM(searches)'])
            ->group('term')
            ->having('SUM(searches) >= ?', $least)
            ->order(['total DESC', 'term ASC'])
            ->limit(self::MOST_TERMS);
        $found = [];
        foreach ($db->fetchAll($query) as $row) {
            if (is_array($row)) {
                $found[] = ['term' => $this->rows->text($row, 'term'), 'searches' => $this->rows->int($row, 'total')];
            }
        }
        $origins = $found === [] ? [] : $this->origins($storeId, $from, $to, array_column($found, 'term'));

        return array_map(
            static fn (array $term): array => $term + ['origins' => $origins[$term['term']] ?? []],
            $found
        );
    }

    /**
     * Get where the searches for some terms began
     *
     * @param int $storeId
     * @param string $from
     * @param string $to
     * @param list<string> $terms
     * @return array<array-key,array<int,int>> Term → category ID → searches
     */
    private function origins(int $storeId, string $from, string $to, array $terms): array
    {
        $query = $this->window($storeId, $from, $to);
        $query->columns(['term', 'category_id', 'total' => 'SUM(searches)'])
            ->where('term IN (?)', $terms)
            ->group(['term', 'category_id'])
            ->order('category_id ASC');
        $origins = [];
        foreach ($this->resource->getConnection()->fetchAll($query) as $row) {
            if (is_array($row)) {
                $origins[$this->rows->text($row, 'term')][$this->rows->int($row, 'category_id')]
                    = $this->rows->int($row, 'total');
            }
        }

        return $origins;
    }

    /**
     * @inheritDoc
     */
    public function removeBefore(int $storeId, string $day): void
    {
        $this->resource->getConnection()->delete(
            $this->resource->getTableName(self::NAME),
            ['store_id = ?' => $storeId, 'search_day < ?' => $day]
        );
    }

    /**
     * Read one store view's days, both included, with no column yet
     *
     * @param int $storeId
     * @param string $from
     * @param string $to
     * @return Select
     */
    private function window(int $storeId, string $from, string $to): Select
    {
        return $this->resource->getConnection()->select()
            ->from($this->resource->getTableName(self::NAME), [])
            ->where('store_id = ?', $storeId)
            ->where('search_day >= ?', $from)
            ->where('search_day <= ?', $to);
    }

    /**
     * Count in the database, where two searches at the same moment both count
     *
     * @return \Zend_Db_Expr
     */
    private function oneMore(): \Zend_Db_Expr
    {
        return $this->expressions->create(['expression' => 'searches + 1']);
    }
}
