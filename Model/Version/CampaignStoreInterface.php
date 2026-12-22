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
 * Changes travel in their stored form; the callers print and parse them. Instants are in UTC, `Y-m-d H:i:s`; a
 * campaign without dates has null for both.
 */
interface CampaignStoreInterface
{
    /**
     * Store a new campaign of a menu
     *
     * @param int $menuId
     * @param string $name
     * @param string $changes
     * @param string|null $startsAt
     * @param string|null $endsAt
     * @param string $savedAt
     * @param string $actor
     * @param string $note '' for none
     * @return int The campaign's id
     */
    public function insertCampaign(
        int $menuId,
        string $name,
        string $changes,
        ?string $startsAt,
        ?string $endsAt,
        string $savedAt,
        string $actor,
        string $note = ''
    ): int;

    /**
     * Replace what a campaign holds
     *
     * @param int $versionId
     * @param string $name
     * @param string $changes
     * @param string|null $startsAt
     * @param string|null $endsAt
     * @param string $savedAt
     * @param string $actor
     * @param int $revision The revision the campaign is left at
     * @param string $note '' for none
     * @return void
     */
    public function updateCampaign(
        int $versionId,
        string $name,
        string $changes,
        ?string $startsAt,
        ?string $endsAt,
        string $savedAt,
        string $actor,
        int $revision,
        string $note
    ): void;

    /**
     * Delete a campaign; a version of another kind is left as it is
     *
     * @param int $versionId
     * @return void
     */
    public function deleteCampaign(int $versionId): void;
}
