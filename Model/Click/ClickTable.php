<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

use Magento\Framework\App\ResourceConnection;

/** Daily counters are independent of the lifetime of the versions that earned them. */
class ClickTable implements ClickTotalsInterface
{
    public const NAME = 'hryvinskyi_mega_menu_click';
    public const DAY = 'click_day';

    /**
     * @param ResourceConnection $resource
     * @param WrittenSnapshots $snapshots
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly WrittenSnapshots $snapshots
    ) {
    }

    /**
     * @inheritDoc
     */
    public function increment(
        int $menuId,
        int $storeId,
        string $revision,
        array $snapshot,
        string $day,
        string $top,
        string $link,
        bool $phone
    ): bool {
        $db = $this->resource->getConnection();
        $select = $this->snapshots->whileCurrent($db->select(), $menuId, $storeId, $revision, $snapshot, [
            self::DAY => '(?)',
            'top_key' => '(?)',
            'link_key' => '(?)',
            'phone' => '(?)',
        ]);
        $insert = $db->insertFromSelect(
            $select,
            $this->resource->getTableName(self::NAME),
            ['menu_id', 'store_id', self::DAY, 'top_key', 'link_key', 'phone', 'version_id']
        );
        $statement = $db->query(
            $insert . ' ON DUPLICATE KEY UPDATE clicks = clicks + 1',
            [$day, $top, $link, (int)$phone]
        );

        return $statement->rowCount() > 0;
    }
}
