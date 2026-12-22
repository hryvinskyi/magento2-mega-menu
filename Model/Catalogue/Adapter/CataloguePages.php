<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Adapter;

use Hryvinskyi\MegaMenu\Model\Catalogue\CataloguePagesInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreAddressInterface;
use Hryvinskyi\MegaMenu\Model\Reference\CatalogueFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Magento\Cms\Api\Data\PageInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\EntityManager\MetadataPool;
use Magento\Store\Model\Store;

/**
 * Reads every CMS page a store view could show from the page tables, in one query
 *
 * The rows come ordered so that the first of each identifier is the page the storefront would show: switched on
 * before switched off, then assigned to the store view itself before assigned to every store view. The page's
 * address is its identifier after the store view's base address.
 */
class CataloguePages implements CataloguePagesInterface
{
    /**
     * @param ResourceConnection $resource
     * @param MetadataPool $metadata
     * @param StoreAddressInterface $addresses
     * @param CatalogueFactoryInterface $catalogue
     * @param RowValues $rows
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly MetadataPool $metadata,
        private readonly StoreAddressInterface $addresses,
        private readonly CatalogueFactoryInterface $catalogue,
        private readonly RowValues $rows
    ) {
    }

    /**
     * @inheritDoc
     */
    public function every(int $storeId): array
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
            ->where('assigned.store_id IN (?)', [Store::DEFAULT_STORE_ID, $storeId])
            ->order(['page.identifier ASC', 'page.is_active DESC', 'assigned.store_id DESC']);

        $base = $this->addresses->baseUrl($storeId);
        $pages = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $identifier = $this->rows->text($row, 'identifier');
            $pages[$identifier] ??= $this->catalogue->page(
                $identifier,
                $this->rows->text($row, 'title'),
                $base . $identifier,
                $this->rows->int($row, 'is_active') === 1
            );
        }

        return array_values($pages);
    }
}
