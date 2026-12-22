<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Adapter;

use Hryvinskyi\MegaMenu\Model\Catalogue\FactFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\PageFactInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\SearchedPagesInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreAddressInterface;
use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Magento\Cms\Api\Data\PageInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\EntityManager\MetadataPool;
use Magento\Store\Model\Store;

/**
 * Reads CMS pages from their tables, one query per answer
 *
 * A page belongs to a store view when it is assigned to the store view or to every store view. Of several with one
 * identifier the one that is switched on wins, then the one assigned to the store view itself, as the storefront's own
 * page lookup decides. The page's address is its identifier after the store view's base address.
 *
 * A search reads the identifiers whose page matches in one query and then reads each of those pages as the store
 * view shows it, so which of two pages of one identifier wins is decided in a single place.
 */
class PageReader implements SearchedPagesInterface
{
    /**
     * @param ResourceConnection $resource
     * @param MetadataPool $metadata
     * @param StoreAddressInterface $addresses
     * @param FactFactoryInterface $facts
     * @param RowValues $rows
     * @param LikeWords $words
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly MetadataPool $metadata,
        private readonly StoreAddressInterface $addresses,
        private readonly FactFactoryInterface $facts,
        private readonly RowValues $rows,
        private readonly LikeWords $words
    ) {
    }

    /**
     * @inheritDoc
     */
    public function get(int $storeId, string $identifier): ?PageFactInterface
    {
        $link = $this->metadata->getMetadata(PageInterface::class)->getLinkField();
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(['page' => $this->resource->getTableName('cms_page')], ['identifier', 'title', 'is_active'])
            ->join(
                ['assigned' => $this->resource->getTableName('cms_page_store')],
                'assigned.' . $link . ' = page.' . $link,
                []
            )
            ->where('page.identifier = ?', $identifier)
            ->where('assigned.store_id IN (?)', [Store::DEFAULT_STORE_ID, $storeId])
            ->order(['page.is_active DESC', 'assigned.store_id DESC'])
            ->limit(1);
        $row = $connection->fetchRow($select);
        if (!is_array($row)) {
            return null;
        }
        $found = $this->rows->text($row, 'identifier');

        return $this->facts->page(
            $found,
            $this->rows->text($row, 'title'),
            $this->addresses->baseUrl($storeId) . $found,
            $this->rows->int($row, 'is_active') === 1
        );
    }

    /**
     * @inheritDoc
     */
    public function named(int $storeId, string $words, int $limit): array
    {
        if ($limit < 1) {
            return [];
        }
        $link = $this->metadata->getMetadata(PageInterface::class)->getLinkField();
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->distinct(true)
            ->from(['page' => $this->resource->getTableName('cms_page')], ['identifier'])
            ->join(
                ['assigned' => $this->resource->getTableName('cms_page_store')],
                'assigned.' . $link . ' = page.' . $link,
                []
            )
            ->where('page.is_active = ?', 1)
            ->where('assigned.store_id IN (?)', [Store::DEFAULT_STORE_ID, $storeId])
            ->where('page.title LIKE ?', $this->words->holding($words))
            ->order('page.identifier ASC')
            ->limit($limit);

        $found = [];
        foreach ($connection->fetchCol($select) as $identifier) {
            $page = is_string($identifier) ? $this->get($storeId, $identifier) : null;
            if ($page !== null) {
                $found[] = $page;
            }
        }

        return $found;
    }

    /**
     * @inheritDoc
     */
    public function existsAnywhere(string $identifier): bool
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('cms_page'), ['identifier'])
            ->where('identifier = ?', $identifier)
            ->limit(1);

        return $connection->fetchCol($select) !== [];
    }
}
