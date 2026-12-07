<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu\Management;

use Hryvinskyi\MegaMenu\Model\Menu\HeaderHandover;
use Hryvinskyi\MegaMenu\Model\Menu\HeaderSlotsInterface;
use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Menu\MenuPlacement;
use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuPlacingInterface;
use Hryvinskyi\MegaMenu\Model\Storage\TransactionInterface;
use Hryvinskyi\MegaMenu\Model\Version\CurrentRegular;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Sets where a menu is placed and the store views it serves, and hands the headers over at once
 *
 * The menu's row, its store views and its header slots change in one transaction, which holds the menu's row before
 * it reads anything of it: a publish of the same menu that is still running finishes first, so its header is never
 * freed behind its back. Once the transaction has committed, a live menu's change is announced with the store views
 * whose header changed hands; a menu never published changes nothing a storefront shows, so nothing is announced.
 */
class PlaceMenu
{
    /**
     * @param MenuRepositoryInterface $menus
     * @param MenuPlacement $placements
     * @param MenuLockInterface $locks
     * @param MenuPlacingInterface $store
     * @param CurrentRegular $current
     * @param HeaderHandover $handover
     * @param HeaderPlacementInterface $headers
     * @param HeaderSlotsInterface $slots
     * @param TransactionInterface $transaction
     * @param LiveChanges $changes
     */
    public function __construct(
        private readonly MenuRepositoryInterface $menus,
        private readonly MenuPlacement $placements,
        private readonly MenuLockInterface $locks,
        private readonly MenuPlacingInterface $store,
        private readonly CurrentRegular $current,
        private readonly HeaderHandover $handover,
        private readonly HeaderPlacementInterface $headers,
        private readonly HeaderSlotsInterface $slots,
        private readonly TransactionInterface $transaction,
        private readonly LiveChanges $changes
    ) {
    }

    /**
     * Place a menu
     *
     * @param int $menuId
     * @param string $place
     * @param list<int> $storeIds
     * @param string $actor
     * @return MenuInterface
     * @throws MenuRefusedException When the place or a store view is not one the menu can have
     * @throws NoSuchEntityException When the menu does not exist
     */
    public function place(int $menuId, string $place, array $storeIds, string $actor): MenuInterface
    {
        $this->menus->get($menuId);
        $this->placements->check($place, $storeIds);
        [$live, $changed] = $this->transaction->run(
            fn (): array => $this->placeLocked($menuId, $place, $storeIds, $actor)
        );
        if ($live) {
            $this->changes->announce($menuId, LiveChanges::PLACED, $changed);
        }

        return $this->menus->get($menuId);
    }

    /**
     * Place the menu inside the transaction, its row held first
     *
     * @param int $menuId
     * @param string $place
     * @param list<int> $storeIds
     * @param string $actor
     * @return array{bool, list<int>} Whether the menu is live, and the store views whose header changed hands
     * @throws NoSuchEntityException When the menu is gone by the time its row is held
     */
    private function placeLocked(int $menuId, string $place, array $storeIds, string $actor): array
    {
        if (!$this->locks->lock($menuId)) {
            throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
        }
        $live = $this->current->isLive($menuId);
        $this->store->place($menuId, $place, $storeIds, $actor);
        $taken = $this->handover->taken($place, $storeIds, $live);
        $givenBack = $this->handover->givenBack($this->headers->storeIdsOf($menuId), $taken);

        return [
            $live,
            array_merge(
                $this->slots->assign($menuId, $taken),
                $this->slots->free($menuId, $givenBack)
            ),
        ];
    }
}
