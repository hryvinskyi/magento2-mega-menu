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
 * Keeps the draft of a menu: reads it and writes it in its stored form
 *
 * Trees travel in their stored form; the callers print and parse them. Instants are in UTC, `Y-m-d H:i:s`. A menu's
 * draft is written with the menu; nothing here creates a second one.
 */
interface DraftStoreInterface
{
    /**
     * Get a menu's draft
     *
     * @param int $menuId
     * @return VersionInterface|null Null when the menu does not exist
     */
    public function draftOf(int $menuId): ?VersionInterface;

    /**
     * Store the draft of a menu that has none yet
     *
     * @param int $menuId
     * @param string $tree
     * @param string $savedAt
     * @param string $actor
     * @return int The draft's id
     */
    public function insertDraft(int $menuId, string $tree, string $savedAt, string $actor): int;

    /**
     * Replace the tree of a menu's draft, recording which time it has been stored
     *
     * Whoever replaces it reads the draft first and gives the count one higher than the one it holds, inside the
     * turn that reading took, so a count is never given twice to two different trees.
     *
     * @param int $menuId
     * @param string $tree
     * @param string $savedAt
     * @param string $actor
     * @param int $revision how many times its tree has been stored, this time counted
     * @return void
     */
    public function replaceDraft(
        int $menuId,
        string $tree,
        string $savedAt,
        string $actor,
        int $revision
    ): void;
}
