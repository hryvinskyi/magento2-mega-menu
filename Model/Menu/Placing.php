<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenuApi\Api\Data\Menu\MenuPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;

/**
 * Places a menu and hands the headers over: the one way the menu's row, its store views and its header slots change
 * together
 *
 * Placing the menu through the contract, publishing its draft and saving the draft of a menu never published all
 * place it here. The caller holds the menu's row inside its transaction and says whether the menu is live: a live
 * menu for the header holds the header of every store view it serves and gives back every other, and a menu not
 * live holds none. Nothing is announced; the caller announces once its transaction has committed.
 */
class Placing
{
    /**
     * @param MenuPlacingInterface $store
     * @param HeaderHandover $handover
     * @param HeaderPlacementInterface $headers
     * @param HeaderSlotsInterface $slots
     */
    public function __construct(
        private readonly MenuPlacingInterface $store,
        private readonly HeaderHandover $handover,
        private readonly HeaderPlacementInterface $headers,
        private readonly HeaderSlotsInterface $slots
    ) {
    }

    /**
     * Place a menu whose row the caller holds
     *
     * @param int $menuId
     * @param MenuPlacementInterface $placement
     * @param bool $live Whether a version of the menu is live once the caller's transaction commits
     * @param string $actor
     * @return list<int> The store views whose header changed hands
     */
    public function apply(int $menuId, MenuPlacementInterface $placement, bool $live, string $actor): array
    {
        $this->store->place($menuId, $placement->getPlace(), $placement->getStoreIds(), $actor);
        $taken = $this->handover->taken($placement->getPlace(), $placement->getStoreIds(), $live);
        $givenBack = $this->handover->givenBack($this->headers->storeIdsOf($menuId), $taken);

        return array_merge(
            $this->slots->assign($menuId, $taken),
            $this->slots->free($menuId, $givenBack)
        );
    }
}
