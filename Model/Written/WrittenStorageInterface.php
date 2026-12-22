<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;

/**
 * Keeps the written menu of a menu and store view: stores it, records a write that changed nothing, removes it
 *
 * One query per call. Instants are in UTC.
 *
 * @phpstan-type Source array{regular:int,effective:int,revision:int}
 */
interface WrittenStorageInterface
{
    /**
     * Store a written menu in place of the one its menu and store view had
     *
     * The day last checked for the dates of display rules is kept as it was.
     *
     * @param WrittenHeadInterface $head
     * @param string $document
     * @param list<string> $ruleDates `Y-m-d`, the days on which a display rule changes its answer
     * @param string|null $nextChangeAt UTC `Y-m-d H:i:s`; null when nothing is scheduled to change
     * @param string $writtenAt UTC `Y-m-d H:i:s`
     * @param Source $source Regular ID, winning ID and the winner's save revision
     * @return void
     */
    public function save(
        WrittenHeadInterface $head,
        string $document,
        array $ruleDates,
        ?string $nextChangeAt,
        string $writtenAt,
        array $source
    ): void;

    /**
     * Record that a written menu was written again and came out as it was
     *
     * @param WrittenHeadInterface $head
     * @param string|null $nextChangeAt UTC `Y-m-d H:i:s`; null when nothing is scheduled to change
     * @param string $writtenAt UTC `Y-m-d H:i:s`
     * @param Source $source
     * @return void
     */
    public function touch(WrittenHeadInterface $head, ?string $nextChangeAt, string $writtenAt, array $source): void;

    /**
     * Remove the written menu of a menu and store view
     *
     * @param int $menuId
     * @param int $storeId
     * @return bool Whether there was one
     */
    public function delete(int $menuId, int $storeId): bool;
}
