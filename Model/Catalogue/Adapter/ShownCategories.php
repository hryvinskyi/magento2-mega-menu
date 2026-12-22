<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Adapter;

use Hryvinskyi\MegaMenu\Model\Catalogue\CatalogueCategoriesInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\FactFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\SearchedCategoriesInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreAddressInterface;
use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\ResourceModel\Category\Collection;
use Magento\Framework\DB\Select;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Reads the categories a store view shows from the catalogue, one query per answer
 *
 * The store view's values come from the category collection, which falls back to the default scope for a value not
 * set in the store view; the address comes from the URL rewrite the catalogue generated for the store view. The
 * rows are read from the collection's query as they are, so no category model is loaded.
 *
 * A store view names a category in its own words when the catalogue holds a name for the category in that store
 * view itself, beside the one every store view falls back to.
 */
class ShownCategories implements SearchedCategoriesInterface, CatalogueCategoriesInterface
{
    private const ADDRESS_WITHOUT_REWRITE = 'catalog/category/view/id/';
    private const NAME = 'name';

    /**
     * @param CategoryCollections $collections
     * @param StoreManagerInterface $storeManager
     * @param StoreAddressInterface $addresses
     * @param FactFactoryInterface $facts
     * @param CategoryImage $images
     * @param RowValues $rows
     * @param LikeWords $words
     */
    public function __construct(
        private readonly CategoryCollections $collections,
        private readonly StoreManagerInterface $storeManager,
        private readonly StoreAddressInterface $addresses,
        private readonly FactFactoryInterface $facts,
        private readonly CategoryImage $images,
        private readonly RowValues $rows,
        private readonly LikeWords $words
    ) {
    }

    /**
     * @inheritDoc
     */
    public function get(int $storeId, int $categoryId): ?CategoryFactInterface
    {
        $categories = $this->shownIn($storeId);
        $this->collections->joinValue($categories, 'is_active', $storeId);
        $categories->addFieldToFilter('entity_id', $categoryId);
        $row = $categories->getConnection()->fetchRow($categories->getSelect());

        return is_array($row)
            ? $this->fact($row, $this->addresses->baseUrl($storeId), $this->rows->int($row, 'is_active') === 1)
            : null;
    }

    /**
     * @inheritDoc
     */
    public function below(int $storeId, int $categoryId, int $depth): array
    {
        if ($depth < 1) {
            return [];
        }
        $categories = $this->shownIn($storeId);
        $categories->addAttributeToFilter('is_active', '1');
        $connection = $categories->getConnection();
        $categories->getSelect()
            ->join(
                ['anchor' => $categories->getEntity()->getEntityTable()],
                $connection->quoteInto('anchor.entity_id = ?', $categoryId),
                []
            )
            ->where("e.path LIKE CONCAT(anchor.path, '/%')")
            ->where('e.level <= anchor.level + ?', $depth)
            ->order(['e.level ASC', 'e.position ASC', 'e.entity_id ASC']);

        $base = $this->addresses->baseUrl($storeId);
        $below = [];
        foreach ($connection->fetchAll($categories->getSelect()) as $row) {
            if (is_array($row)) {
                $category = $this->fact($row, $base, true);
                $below[$category->getParentId()][] = $category;
            }
        }

        return $below;
    }

    /**
     * @inheritDoc
     */
    public function named(int $storeId, string $words, int $limit): array
    {
        if ($limit < 1) {
            return [];
        }
        $categories = $this->shownIn($storeId);
        $categories->addAttributeToFilter('is_active', '1');
        $categories->addAttributeToFilter('name', ['like' => $this->words->holding($words)]);
        $categories->getSelect()->order(['name ASC', 'e.entity_id ASC'])->limit($limit);

        $base = $this->addresses->baseUrl($storeId);
        $found = [];
        foreach ($categories->getConnection()->fetchAll($categories->getSelect()) as $row) {
            if (is_array($row)) {
                $found[] = $this->fact($row, $base, true);
            }
        }

        return $found;
    }

    /**
     * @inheritDoc
     */
    public function namesOf(int $storeId, array $categoryIds): array
    {
        $wanted = array_values(array_unique(array_filter($categoryIds, static fn (int $id): bool => $id > 0)));
        if ($wanted === []) {
            return [];
        }
        $categories = $this->shownIn($storeId);
        $categories->addFieldToFilter('entity_id', ['in' => $wanted]);

        $names = [];
        foreach ($categories->getConnection()->fetchAll($categories->getSelect()) as $row) {
            if (is_array($row)) {
                $names[$this->rows->int($row, 'entity_id')] = $this->rows->text($row, 'name');
            }
        }

        return $names;
    }

    /**
     * @inheritDoc
     */
    public function every(int $storeId): array
    {
        $categories = $this->shownIn($storeId);
        $this->collections->joinValue($categories, 'is_active', $storeId);
        $categories->getSelect()->order(['e.level ASC', 'e.position ASC', 'e.entity_id ASC']);

        $base = $this->addresses->baseUrl($storeId);
        $every = [];
        foreach ($categories->getConnection()->fetchAll($categories->getSelect()) as $row) {
            if (is_array($row)) {
                $every[] = $this->fact($row, $base, $this->rows->int($row, 'is_active') === 1);
            }
        }

        return $every;
    }

    /**
     * @inheritDoc
     */
    public function ownNamed(int $storeId): array
    {
        $categories = $this->collections->ofStoreView($storeId);
        $this->insideRootOf($categories, $storeId);
        $name = $categories->getAttribute(self::NAME);
        $link = $categories->getEntity()->getLinkField();
        $connection = $categories->getConnection();
        $select = $categories->getSelect()
            ->reset(Select::COLUMNS)
            ->columns(['entity_id' => 'e.entity_id'])
            ->join(
                ['own' => $name->getBackendTable()],
                implode(' AND ', [
                    'own.' . $link . ' = e.' . $link,
                    $connection->quoteInto('own.attribute_id = ?', (int)$name->getAttributeId()),
                    $connection->quoteInto('own.store_id = ?', $storeId),
                ]),
                []
            );

        return $this->rows->ints($connection->fetchCol($select));
    }

    /**
     * @inheritDoc
     */
    public function rootOf(int $storeId): int
    {
        $groupId = $this->storeManager->getStore($storeId)->getStoreGroupId();

        return (int)$this->storeManager->getGroup((string)$groupId)->getRootCategoryId();
    }

    /**
     * The categories inside a store view's root with the values a fact needs, and the store view's address of each
     *
     * @param int $storeId
     * @return Collection
     */
    private function shownIn(int $storeId): Collection
    {
        $categories = $this->collections->ofStoreView($storeId);
        foreach ([self::NAME, 'include_in_menu', 'image'] as $code) {
            $this->collections->joinValue($categories, $code, $storeId);
        }
        $categories->joinUrlRewrite();
        $this->insideRootOf($categories, $storeId);

        return $categories;
    }

    /**
     * Keep the categories below a store view's root category
     *
     * @param Collection $categories
     * @param int $storeId
     * @return void
     */
    private function insideRootOf(Collection $categories, int $storeId): void
    {
        $categories->addFieldToFilter(
            'path',
            ['like' => Category::TREE_ROOT_ID . '/' . $this->rootOf($storeId) . '/%']
        );
    }

    /**
     * A category of a row the collection's query answered
     *
     * @param array<array-key,mixed> $row
     * @param string $base the store view's base address for links
     * @param bool $active
     * @return CategoryFactInterface
     */
    private function fact(array $row, string $base, bool $active): CategoryFactInterface
    {
        $id = $this->rows->int($row, 'entity_id');
        $path = $this->rows->text($row, 'request_path');

        return $this->facts->category(
            $id,
            $this->rows->int($row, 'parent_id'),
            $this->rows->text($row, 'name'),
            $base . ($path === '' ? self::ADDRESS_WITHOUT_REWRITE . $id : $path),
            $active,
            $this->rows->int($row, 'include_in_menu') === 1,
            $this->images->pathOf($this->rows->text($row, 'image'))
        );
    }
}
