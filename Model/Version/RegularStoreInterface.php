<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * Keeps the regular versions of a menu: reads them, writes a new one and removes the ones no longer kept
 *
 * Trees travel in their stored form; the callers print and parse them. A Design is stored with the tree. Instants are in UTC, `Y-m-d H:i:s`.
 */
interface RegularStoreInterface
{
    /**
     * Get the regular versions of a menu
     *
     * @param int $menuId
     * @return list<VersionInterface> By number, the first first
     */
    public function regularsOf(int $menuId): array;

    /**
     * Store a regular version of a menu published at once: it counts as applied when it is saved
     *
     * @param int $menuId
     * @param int $number
     * @param string $tree
     * @param MenuDesignInterface $design
     * @param string $liveFrom The instant it goes live
     * @param string $savedAt
     * @param string $actor
     * @param string $note
     * @return int The version's id
     */
    public function insertRegular(
        int $menuId,
        int $number,
        string $tree,
        MenuDesignInterface $design,
        string $liveFrom,
        string $savedAt,
        string $actor,
        string $note
    ): int;

    /**
     * Delete versions
     *
     * @param list<int> $versionIds
     * @return void
     */
    public function deleteByIds(array $versionIds): void;
}
