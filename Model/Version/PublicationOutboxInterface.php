<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

/**
 * Scheduled publication announcements survive the versions they describe.
 */
interface PublicationOutboxInterface
{
    /**
     * Record the announcement in the transaction applying the placement.
     *
     * @param int $versionId
     * @param int $menuId
     * @param list<int> $storeIds Store views whose header changed hands
     * @return void
     */
    public function record(int $versionId, int $menuId, array $storeIds): void;

    /**
     * Read outstanding announcements in application order under the minute job's lock.
     *
     * @return array<int, array{menuId: int, storeIds: list<int>}> Keyed by version id
     */
    public function pending(): array;

    /**
     * Remove the announcement only after the purge and event dispatch both returned.
     *
     * @param int $versionId
     * @return void
     */
    public function acknowledge(int $versionId): void;
}
