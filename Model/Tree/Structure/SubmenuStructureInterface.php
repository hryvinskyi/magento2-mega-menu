<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

/**
 * The shape of what opens under an item, for one value of the item's `sub` field
 *
 * Members fill the pool of submenus (`SubmenuStructures`, argument `structures`), each found by its code.
 */
interface SubmenuStructureInterface
{
    /**
     * Get the value of `sub` this member answers for
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * Whether an item standing in this place may open this kind of submenu
     *
     * @param Place $place
     * @param int $depth How many parts stand above the item
     * @return bool
     */
    public function opensIn(Place $place, int $depth): bool;

    /**
     * Get the place the item's children stand in
     *
     * @return Place|null Null when the item holds no part
     */
    public function placeOfChildren(): ?Place;

    /**
     * Get the fields an item needs besides its own required ones
     *
     * @return list<string>
     */
    public function getRequiredFields(): array;
}
