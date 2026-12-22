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
 * Keeps the draft of a menu: reads it and writes it in its stored form
 *
 * Trees travel in their stored form; the callers print and parse them. A Design is stored with the tree, and so is
 * the placement the draft will have once published. Instants are in UTC, `Y-m-d H:i:s`. A menu's draft is written
 * with the menu; nothing here creates a second one.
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
     * @param MenuDesignInterface $design
     * @param string $savedAt
     * @param string $actor
     * @return int The draft's id
     */
    public function insertDraft(
        int $menuId,
        string $tree,
        MenuDesignInterface $design,
        string $savedAt,
        string $actor
    ): int;

    /**
     * Replace the tree, the Design and, when one is given, the placement of a menu's draft, recording which time it
     * has been stored
     *
     * Whoever replaces it reads the draft first and gives the count one higher than the one it holds, inside the
     * turn that reading took, so a count is never given twice to two different drafts. Where a published version put
     * back came from is replaced too, so it holds until the next time the draft is stored.
     *
     * @param int $menuId
     * @param string $tree
     * @param MenuDesignInterface $design
     * @param string $savedAt
     * @param string $actor
     * @param int $revision how many times the draft has been stored, this time counted
     * @param MenuPlacementInterface|null $placement null to leave the draft's placement as it is
     * @param int|null $restoredFrom The number of the published version put back; null when none was
     * @return void
     */
    public function replaceDraft(
        int $menuId,
        string $tree,
        MenuDesignInterface $design,
        string $savedAt,
        string $actor,
        int $revision,
        ?MenuPlacementInterface $placement = null,
        ?int $restoredFrom = null
    ): void;

    /**
     * Replace the placement of a menu's draft and nothing else it holds, recording which time it has been stored
     *
     * @param int $menuId
     * @param MenuPlacementInterface $placement
     * @param string $savedAt
     * @param string $actor
     * @param int $revision how many times the draft has been stored, this time counted
     * @return void
     */
    public function replacePlacement(
        int $menuId,
        MenuPlacementInterface $placement,
        string $savedAt,
        string $actor,
        int $revision
    ): void;
}
