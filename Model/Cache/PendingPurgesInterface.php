<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Cache;

/**
 * The tags a writer could not purge after storing a change.
 */
interface PendingPurgesInterface
{
    /**
     * Keep each failed batch separately, even when another writer failed on the same tags.
     *
     * @param list<string> $tags
     * @return void
     */
    public function record(array $tags): void;

    /**
     * Read outstanding batches under the minute job's lock.
     *
     * @return array<string, list<string>> Tags keyed by batch identifier
     */
    public function pending(): array;

    /**
     * Forget only the batch whose purge succeeded.
     *
     * @param string $id
     * @return void
     */
    public function acknowledge(string $id): void;
}
