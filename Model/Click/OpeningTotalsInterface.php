<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

/**
 * The openings of a menu's submenus, added up by day.
 *
 * @phpstan-import-type Snapshot from WrittenSnapshotsInterface
 * @phpstan-type Opening array{top:string,opens:int,followed:int}
 */
interface OpeningTotalsInterface
{
    /**
     * Add the openings of one page view together unless another write superseded the snapshot.
     *
     * @param int $menuId
     * @param int $storeId
     * @param string $revision
     * @param Snapshot $snapshot
     * @param string $day
     * @param non-empty-list<Opening> $openings One for each bar entry
     * @param bool $phone
     * @return bool
     */
    public function add(
        int $menuId,
        int $storeId,
        string $revision,
        array $snapshot,
        string $day,
        array $openings,
        bool $phone
    ): bool;
}
