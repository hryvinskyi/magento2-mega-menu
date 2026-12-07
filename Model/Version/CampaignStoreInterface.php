<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

/**
 * Keeps the campaigns of a menu: writes a new one, replaces what one holds and deletes one
 *
 * Changes travel in their stored form; the callers print and parse them. Instants are in UTC, `Y-m-d H:i:s`.
 */
interface CampaignStoreInterface
{
    /**
     * Store a new campaign of a menu
     *
     * @param int $menuId
     * @param string $name
     * @param string $changes
     * @param string $startsAt
     * @param string $endsAt
     * @param string $savedAt
     * @param string $actor
     * @return int The campaign's id
     */
    public function insertCampaign(
        int $menuId,
        string $name,
        string $changes,
        string $startsAt,
        string $endsAt,
        string $savedAt,
        string $actor
    ): int;

    /**
     * Replace what a campaign holds
     *
     * @param int $versionId
     * @param string $name
     * @param string $changes
     * @param string $startsAt
     * @param string $endsAt
     * @param string $savedAt
     * @param string $actor
     * @return void
     */
    public function updateCampaign(
        int $versionId,
        string $name,
        string $changes,
        string $startsAt,
        string $endsAt,
        string $savedAt,
        string $actor
    ): void;

    /**
     * Delete a campaign; a version of another kind is left as it is
     *
     * @param int $versionId
     * @return void
     */
    public function deleteCampaign(int $versionId): void;
}
