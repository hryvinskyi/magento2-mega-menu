<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\Placing;
use Hryvinskyi\MegaMenu\Model\Storage\TransactionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * Applies each due placement once under the menu lock.
 *
 * The applied time, header assignments and announcement commit together. Retrying the announcement never
 * assigns a header again. A version without a placement was published at once, before a publish could be set for a
 * time: there is nothing of it to apply, so it is only marked as applied.
 */
class ScheduledGoingLive
{
    /**
     * @param TransactionInterface $transaction
     * @param MenuLockInterface $menuLocks
     * @param ScheduledStoreInterface $scheduled
     * @param Placing $placing
     * @param KeptVersions $kept
     * @param PublicationOutboxInterface $outbox
     */
    public function __construct(
        private readonly TransactionInterface $transaction,
        private readonly MenuLockInterface $menuLocks,
        private readonly ScheduledStoreInterface $scheduled,
        private readonly Placing $placing,
        private readonly KeptVersions $kept,
        private readonly PublicationOutboxInterface $outbox
    ) {
    }

    /**
     * Apply a publish whose time has come
     *
     * @param VersionInterface $due The publish as it was found
     * @param string $now UTC `Y-m-d H:i:s`
     * @return bool Whether this call applied it
     */
    public function apply(VersionInterface $due, string $now): bool
    {
        return $this->transaction->run(fn (): bool => $this->applyLocked($due, $now));
    }

    /**
     * Apply the publish inside the transaction, the menu's row locked first
     *
     * @param VersionInterface $due
     * @param string $now
     * @return bool Whether this call applied the publication
     */
    private function applyLocked(VersionInterface $due, string $now): bool
    {
        $menuId = $due->getMenuId();
        if (!$this->menuLocks->lock($menuId)) {
            return false;
        }
        $pending = $this->scheduled->dueBy($now, $menuId)[0] ?? null;
        if ($pending === null || $pending->getId() !== $due->getId()) {
            return false;
        }
        $placement = $pending->getPlacement();
        if (!$this->scheduled->markApplied($pending->getId(), $now) || $placement === null) {
            return false;
        }
        $changed = $this->placing->apply($menuId, $placement, true, $pending->getSavedBy());
        $this->kept->removeBeyondKept($menuId, $now);
        $this->outbox->record($pending->getId(), $menuId, $changed);

        return true;
    }
}
