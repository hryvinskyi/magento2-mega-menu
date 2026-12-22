<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

/**
 * The clicks on the links of a menu, added up by day.
 *
 * @phpstan-import-type Snapshot from WrittenSnapshotsInterface
 */
interface ClickTotalsInterface
{
    /**
     * Count a navigation unless another write superseded the snapshot.
     *
     * @param int $menuId
     * @param int $storeId
     * @param string $revision
     * @param Snapshot $snapshot
     * @param string $day
     * @param string $top
     * @param string $link
     * @param bool $phone
     * @return bool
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
    ): bool;
}
