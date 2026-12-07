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
 * Reads the heads of the written menus, one query per call
 *
 * A head is read without the document, so a page that only chooses a cached copy never reads the menu itself.
 */
interface WrittenHeadsInterface
{
    /**
     * Get the head of the written menu of a menu and store view
     *
     * @param int $menuId
     * @param int $storeId
     * @return WrittenHeadInterface|null Null when the menu has no written menu for the store view
     */
    public function head(int $menuId, int $storeId): ?WrittenHeadInterface;

    /**
     * Get the menu the header of a store view shows, with the head of its written menu there
     *
     * @param int $storeId
     * @return array{int, WrittenHeadInterface|null}|null The menu's id and its head, the head null when the menu
     *         has no written menu for the store view; null when the header shows no menu
     */
    public function headerOf(int $storeId): ?array;

    /**
     * Get the menu that has an identifier, with the head of its written menu for a store view
     *
     * @param string $code
     * @param int $storeId
     * @return array{int, WrittenHeadInterface|null}|null The menu's id and its head, the head null when the menu
     *         has no written menu for the store view; null when no menu has the identifier
     */
    public function ofCode(string $code, int $storeId): ?array;
}
