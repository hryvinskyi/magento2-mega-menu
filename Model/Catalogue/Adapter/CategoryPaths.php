<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Adapter;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryPathsInterface;
use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Reads a category's path of URL keys and the address it is served at from the catalogue, one query per answer
 *
 * The keys are read at the default scope, so the path of a category is the same whichever store view asks for it;
 * the address comes from the URL rewrite the catalogue generated for the default store view.
 */
class CategoryPaths implements CategoryPathsInterface
{
    private const LEVEL_BELOW_ROOT = 2;

    /**
     * @param CategoryCollections $collections
     * @param StoreManagerInterface $storeManager
     * @param RowValues $rows
     */
    public function __construct(
        private readonly CategoryCollections $collections,
        private readonly StoreManagerInterface $storeManager,
        private readonly RowValues $rows
    ) {
    }

    /**
     * @inheritDoc
     */
    public function pathOf(int $categoryId): ?string
    {
        $categories = $this->collections->ofStoreView(Store::DEFAULT_STORE_ID);
        $this->collections->joinValue($categories, 'url_key', Store::DEFAULT_STORE_ID);
        $connection = $categories->getConnection();
        $categories->getSelect()
            ->join(
                ['anchor' => $categories->getEntity()->getEntityTable()],
                $connection->quoteInto('anchor.entity_id = ?', $categoryId),
                []
            )
            ->where("CONCAT(anchor.path, '/') LIKE CONCAT(e.path, '/%')")
            ->where('e.level >= ?', self::LEVEL_BELOW_ROOT)
            ->order('e.level ASC');

        $keys = [];
        foreach ($connection->fetchAll($categories->getSelect()) as $row) {
            $key = is_array($row) ? $this->rows->text($row, 'url_key') : '';
            if ($key === '') {
                return null;
            }
            $keys[] = $key;
        }

        return $keys === [] ? null : implode('/', $keys);
    }

    /**
     * @inheritDoc
     */
    public function addressOf(int $categoryId): string
    {
        $storeId = (int)$this->storeManager->getDefaultStoreView()?->getId();
        $categories = $this->collections->ofStoreView($storeId);
        $categories->joinUrlRewrite();
        $categories->addFieldToFilter('entity_id', $categoryId);
        $row = $categories->getConnection()->fetchRow($categories->getSelect());
        $path = is_array($row) ? $this->rows->text($row, 'request_path') : '';

        return $path === '' ? '' : '/' . $path;
    }

    /**
     * @inheritDoc
     */
    public function idOfPath(string $path): ?int
    {
        $keys = explode('/', trim($path, '/'));
        if (in_array('', $keys, true)) {
            return null;
        }
        $categories = $this->collections->ofStoreView(Store::DEFAULT_STORE_ID);
        $categories->addAttributeToFilter('url_key', ['in' => array_values(array_unique($keys))]);
        $categories->addFieldToFilter(
            'level',
            ['from' => self::LEVEL_BELOW_ROOT, 'to' => self::LEVEL_BELOW_ROOT + count($keys) - 1]
        );

        $found = [];
        foreach ($categories->getConnection()->fetchAll($categories->getSelect()) as $row) {
            if (is_array($row)) {
                $found[$this->rows->int($row, 'entity_id')] = [
                    'path' => $this->rows->text($row, 'path'),
                    'key' => $this->rows->text($row, 'url_key'),
                ];
            }
        }

        return $this->first($this->matching($found, $keys));
    }

    /**
     * The categories whose own key and whose ancestors' keys below the root are the keys of the path
     *
     * @param array<int,array{path:string,key:string}> $found the categories that have one of the keys
     * @param list<string> $keys
     * @return array<int, int> category ID → the root it stands under
     */
    private function matching(array $found, array $keys): array
    {
        $matching = [];
        foreach ($found as $id => $category) {
            $ids = array_map('intval', explode('/', $category['path']));
            $belowRoot = array_slice($ids, self::LEVEL_BELOW_ROOT);
            if (count($belowRoot) !== count($keys)) {
                continue;
            }
            foreach ($belowRoot as $position => $ancestorId) {
                if (($found[$ancestorId]['key'] ?? null) !== $keys[$position]) {
                    continue 2;
                }
            }
            $matching[$id] = $ids[1];
        }

        return $matching;
    }

    /**
     * The category under the default store group's root, otherwise the one under the root of the lowest ID
     *
     * @param array<int,int> $matching category ID → its root
     * @return int|null
     */
    private function first(array $matching): ?int
    {
        $defaultRoot = $this->defaultRoot();
        uksort(
            $matching,
            static fn (int $a, int $b): int => [$matching[$a] !== $defaultRoot, $matching[$a], $a]
                <=> [$matching[$b] !== $defaultRoot, $matching[$b], $b]
        );

        return array_key_first($matching);
    }

    /**
     * The root category of the default store group
     *
     * @return int 0 when the shop has no default store view
     */
    private function defaultRoot(): int
    {
        $store = $this->storeManager->getDefaultStoreView();

        return $store === null
            ? 0
            : (int)$this->storeManager->getGroup((string)$store->getStoreGroupId())->getRootCategoryId();
    }
}
