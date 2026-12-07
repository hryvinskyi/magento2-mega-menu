<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu\Management;

use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Menu\MenuDeletionInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Storage\TransactionInterface;
use Hryvinskyi\MegaMenu\Model\Version\CurrentRegular;
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;

/**
 * Deletes a menu with its versions, its schedule, its header slots and its written copies
 *
 * The headers it held show the theme's own menu again. The transaction holds the menu's row before it reads
 * anything of it, so a publish of the same menu that is still running finishes first and the headers it took are
 * freed with the menu. Once the deletion has committed, the deletion of a live menu is announced with the store
 * views whose header it held; a menu never published was shown nowhere, and a menu that is gone already is left
 * alone.
 */
class DeleteMenu
{
    /**
     * @param MenuLockInterface $locks
     * @param MenuDeletionInterface $store
     * @param CurrentRegular $current
     * @param HeaderPlacementInterface $headers
     * @param TransactionInterface $transaction
     * @param LiveChanges $changes
     */
    public function __construct(
        private readonly MenuLockInterface $locks,
        private readonly MenuDeletionInterface $store,
        private readonly CurrentRegular $current,
        private readonly HeaderPlacementInterface $headers,
        private readonly TransactionInterface $transaction,
        private readonly LiveChanges $changes
    ) {
    }

    /**
     * Delete a menu; a menu that does not exist is gone already
     *
     * @param int $menuId
     * @return void
     */
    public function delete(int $menuId): void
    {
        [$live, $held] = $this->transaction->run(function () use ($menuId): array {
            if (!$this->locks->lock($menuId)) {
                return [false, []];
            }
            $live = $this->current->isLive($menuId);
            $held = $this->headers->storeIdsOf($menuId);
            $this->store->delete($menuId);

            return [$live, $held];
        });
        if ($live) {
            $this->changes->announce($menuId, LiveChanges::DELETED, $held);
        }
    }
}
