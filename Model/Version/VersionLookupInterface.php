<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * Reads the stored versions of the menus, whatever kind they are
 *
 * Trees and changes travel in their stored form; the callers parse them. Instants are in UTC, `Y-m-d H:i:s`.
 */
interface VersionLookupInterface
{
    /**
     * Get a version by its id
     *
     * @param int $versionId
     * @return VersionInterface|null
     */
    public function find(int $versionId): ?VersionInterface;

    /**
     * Get every version of a menu
     *
     * @param int $menuId
     * @return list<VersionInterface> Newest first: by the instant saved, then by id
     */
    public function listOf(int $menuId): array;
}
