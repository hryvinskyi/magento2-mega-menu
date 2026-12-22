<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

use Hryvinskyi\MegaMenu\Model\Written\WrittenStorageInterface;

/**
 * What a written menu says about the versions it was written from.
 *
 * @phpstan-import-type Source from WrittenStorageInterface
 * @phpstan-type Snapshot array{writtenAt:string,source:Source}
 */
interface WrittenSnapshotsInterface
{
    /**
     * Read the UTC write time and version evidence together, including refreshes with identical content.
     *
     * @param int $menuId
     * @param int $storeId
     * @param string $revision
     * @param string $instant
     * @return Snapshot|null Null when the menu was written again or a scheduled switch awaits a write
     */
    public function snapshot(int $menuId, int $storeId, string $revision, string $instant): ?array;
}
