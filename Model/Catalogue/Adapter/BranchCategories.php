<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Adapter;

use Hryvinskyi\MegaMenu\Model\Storage\RowValues;

/**
 * The categories whose pages together list what a category stands for in a store view
 *
 * An anchor category's own page lists the products of the categories below it, so it stands alone, and so does the
 * store view's root, whose listing holds every product. The page of any other category lists only the products
 * assigned to the category itself, which for a landing page is none. Such a category comes with the switched on
 * categories below it, down to where one is switched off.
 */
class BranchCategories
{
    /** The level of a store view's root category */
    private const ROOT_LEVEL = 1;
    private const ANCHOR = 'is_anchor';
    private const ACTIVE = 'is_active';

    /**
     * @param CategoryCollections $collections
     * @param RowValues $rows
     */
    public function __construct(
        private readonly CategoryCollections $collections,
        private readonly RowValues $rows
    ) {
    }

    /**
     * The category, followed by the ones below it when its own page leaves their products out
     *
     * @param int $storeId
     * @param int $categoryId
     * @return non-empty-list<int>
     */
    public function of(int $storeId, int $categoryId): array
    {
        $categories = $this->collections->ofStoreView($storeId);
        $this->collections->joinValue($categories, self::ANCHOR, $storeId);
        $this->collections->joinValue($categories, self::ACTIVE, $storeId);
        $connection = $categories->getConnection();
        $select = $categories->getSelect()
            ->join(
                ['top' => $categories->getEntity()->getEntityTable()],
                $connection->quoteInto('top.entity_id = ?', $categoryId),
                []
            )
            ->where("e.entity_id = top.entity_id OR e.path LIKE CONCAT(top.path, '/%')")
            ->where('top.level > ?', self::ROOT_LEVEL)
            ->order('e.level ASC');

        $branch = [$categoryId => $categoryId];
        foreach ($connection->fetchAll($select) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = $this->rows->int($row, 'entity_id');
            if ($id === $categoryId) {
                if ($this->rows->int($row, self::ANCHOR) === 1) {
                    break;
                }
                continue;
            }
            if ($this->rows->int($row, self::ACTIVE) === 1 && isset($branch[$this->rows->int($row, 'parent_id')])) {
                $branch[$id] = $id;
            }
        }

        return array_values($branch);
    }
}
