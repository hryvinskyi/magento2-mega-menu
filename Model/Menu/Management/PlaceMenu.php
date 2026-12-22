<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu\Management;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Menu\MenuPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Menu\MenuPlacementFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuPlacement;
use Hryvinskyi\MegaMenu\Model\Menu\Placing;
use Hryvinskyi\MegaMenu\Model\Storage\Instant;
use Hryvinskyi\MegaMenu\Model\Storage\TransactionInterface;
use Hryvinskyi\MegaMenu\Model\Version\ClosedRequests;
use Hryvinskyi\MegaMenu\Model\Version\CurrentRegular;
use Hryvinskyi\MegaMenu\Model\Version\DraftStoreInterface;
use Hryvinskyi\MegaMenu\Model\Version\ScheduledStoreInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Sets where a menu is placed and the store views it serves, hands the headers over at once, and writes the same
 * placement to the menu's draft and to a version that waits for its time
 *
 * The menu's row, its store views, its header slots and those placements change in one transaction, which
 * holds the menu's row before it reads anything of it: a publish of the same menu that is still running finishes
 * first, so its header is never freed behind its back. The two placements are written so that the next publish, and
 * the one already set for a time, keep this placement, whoever placed the menu. A request to publish the draft is
 * closed when the draft now holds nothing else to publish. The draft's tree and Design stay as
 * they are, and its revision moves on: an editor that read the draft before is told on its next save instead of
 * sending back the placement it held. Once the transaction has committed, a live menu's change is announced with the
 * store views whose header changed hands; a menu never published changes nothing a storefront shows, so nothing is
 * announced.
 */
class PlaceMenu
{
    /**
     * @param MenuRepositoryInterface $menus
     * @param MenuPlacement $placements
     * @param MenuLockInterface $locks
     * @param CurrentRegular $current
     * @param Placing $placing
     * @param MenuPlacementFactoryInterface $placementFactory
     * @param DraftStoreInterface $drafts
     * @param ScheduledStoreInterface $scheduled
     * @param ClosedRequests $requests
     * @param UtcClockInterface $clock
     * @param TransactionInterface $transaction
     * @param LiveChanges $changes
     */
    public function __construct(
        private readonly MenuRepositoryInterface $menus,
        private readonly MenuPlacement $placements,
        private readonly MenuLockInterface $locks,
        private readonly CurrentRegular $current,
        private readonly Placing $placing,
        private readonly MenuPlacementFactoryInterface $placementFactory,
        private readonly DraftStoreInterface $drafts,
        private readonly ScheduledStoreInterface $scheduled,
        private readonly ClosedRequests $requests,
        private readonly UtcClockInterface $clock,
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
        $placement = $this->placementFactory->create($place, $storeIds);
        [$live, $changed] = $this->transaction->run(
            fn (): array => $this->placeLocked($menuId, $placement, $actor)
        );
        if ($live) {
            $this->changes->announce($menuId, LiveChanges::PLACED, $changed);
        }

        return $this->menus->get($menuId);
    }

    /**
     * Place the menu and its draft inside the transaction, the menu's row held first
     *
     * @param int $menuId
     * @param MenuPlacementInterface $placement
     * @param string $actor
     * @return array{bool, list<int>} Whether the menu is live, and the store views whose header changed hands
     * @throws NoSuchEntityException When the menu is gone by the time its row is held
     */
    private function placeLocked(int $menuId, MenuPlacementInterface $placement, string $actor): array
    {
        if (!$this->locks->lock($menuId)) {
            throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
        }
        $live = $this->current->isLive($menuId);
        $changed = $this->placing->apply($menuId, $placement, $live, $actor);
        $draft = $this->drafts->draftOf($menuId)
            ?? throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
        $this->drafts->replacePlacement(
            $menuId,
            $placement,
            $this->clock->now()->format(Instant::FORMAT),
            $actor,
            $draft->getRevision() + 1
        );
        $this->scheduled->replaceWaitingPlacement($menuId, $placement);
        $this->requests->draftReplaced($menuId, false);

        return [$live, $changed];
    }
}
