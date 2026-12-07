<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Adapter;

use Hryvinskyi\MegaMenu\Model\Catalogue\CmsBlockReaderInterface;
use Magento\Cms\Api\Data\BlockInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\EntityManager\MetadataPool;
use Magento\Store\Model\Store;

/**
 * Reads CMS blocks from their tables, one query per answer
 *
 * A block is shown in a store view when it is enabled and assigned to the store view or to every store view; one
 * assigned to the store view itself wins.
 */
class CmsBlockReader implements CmsBlockReaderInterface
{
    /**
     * @param ResourceConnection $resource
     * @param MetadataPool $metadata
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly MetadataPool $metadata
    ) {
    }

    /**
     * @inheritDoc
     */
    public function idOf(int $storeId, string $identifier): ?int
    {
        $link = $this->metadata->getMetadata(BlockInterface::class)->getLinkField();
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(['block' => $this->resource->getTableName('cms_block')], ['block_id'])
            ->join(
                ['assigned' => $this->resource->getTableName('cms_block_store')],
                'assigned.' . $link . ' = block.' . $link,
                []
            )
            ->where('block.identifier = ?', $identifier)
            ->where('block.is_active = ?', 1)
            ->where('assigned.store_id IN (?)', [Store::DEFAULT_STORE_ID, $storeId])
            ->order('assigned.store_id DESC')
            ->limit(1);
        $id = $connection->fetchOne($select);

        return is_numeric($id) ? (int)$id : null;
    }
}
