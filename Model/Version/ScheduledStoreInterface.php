<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenuApi\Api\Data\Menu\MenuPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * Keeps the publishes set for a time: regular versions that wait to be applied
 *
 * A future version can be cancelled. A due version keeps its place in history while the minute job applies its
 * placement or a newer immediate publication supersedes it. Instants are in UTC, `Y-m-d H:i:s`.
 */
interface ScheduledStoreInterface
{
    /**
     * Store a regular version that waits to be applied at its time
     *
     * @param int $menuId
     * @param int $number
     * @param string $tree
     * @param MenuDesignInterface $design
     * @param MenuPlacementInterface $placement Where the menu is placed when it is applied
     * @param string $liveFrom The instant it goes live
     * @param string $savedAt
     * @param string $actor
     * @param string $note
     * @return int The version's id
     */
    public function insertScheduled(
        int $menuId,
        int $number,
        string $tree,
        MenuDesignInterface $design,
        MenuPlacementInterface $placement,
        string $liveFrom,
        string $savedAt,
        string $actor,
        string $note
    ): int;

    /**
     * Get the regular version of a menu that can still be cancelled
     *
     * @param int $menuId
     * @param string $instant Now
     * @return VersionInterface|null Null when none waits
     */
    public function pendingOf(int $menuId, string $instant): ?VersionInterface;

    /**
     * Give the publications of a menu that wait to be applied another placement
     *
     * @param int $menuId
     * @param MenuPlacementInterface $placement Where the menu is placed when they are applied
     * @return void
     */
    public function replaceWaitingPlacement(int $menuId, MenuPlacementInterface $placement): void;

    /**
     * Delete only publications that have not yet taken effect
     *
     * @param int $menuId
     * @param string $instant Now, with the menu locked
     * @return int How many were deleted
     */
    public function deletePending(int $menuId, string $instant): int;

    /**
     * Get the regular versions that wait to be applied and whose time has come
     *
     * @param string $instant Now
     * @param int|null $menuId Null for every menu
     * @return list<VersionInterface> Earliest first
     */
    public function dueBy(string $instant, ?int $menuId = null): array;

    /**
     * Close a due publication when its placement is applied or superseded by a publish now
     *
     * @param int $versionId
     * @param string $appliedAt
     * @return bool Whether this call applied it; false when it was applied already or is gone
     */
    public function markApplied(int $versionId, string $appliedAt): bool;
}
