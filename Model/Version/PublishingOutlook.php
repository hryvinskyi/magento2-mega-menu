<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Menu\MenuPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingOutlookInterface;
use Hryvinskyi\MegaMenu\Model\Menu\HeaderHandover;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Reads what publishing a menu would do to its place and to the headers of the shop's store views
 *
 * It asks the same handover that publishing itself asks, with the menu taken as live, about the placement
 * publishing applies, the draft's, so what a screen says before it publishes and what publishing then does cannot
 * drift apart. Nothing is written.
 *
 * A placement is the same whatever order its store views are named in. Between the time a publish was set for and
 * the minute job the menu stands where that publish places it, and the headers are about to follow.
 */
class PublishingOutlook implements PublishingOutlookInterface
{
    /**
     * @param DraftStoreInterface $drafts
     * @param HeaderHandover $handover
     * @param HeaderPlacementInterface $headers
     */
    public function __construct(
        private readonly DraftStoreInterface $drafts,
        private readonly HeaderHandover $handover,
        private readonly HeaderPlacementInterface $headers
    ) {
    }

    /**
     * @inheritDoc
     */
    public function headersTakenBy(int $menuId): array
    {
        $placement = $this->drafts->draftOf($menuId)?->getPlacement()
            ?? throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));

        return $this->takenBy($menuId, $placement);
    }

    /**
     * @inheritDoc
     */
    public function movesMenu(VersionInterface $live, VersionInterface $draft, MenuInterface $menu): bool
    {
        $placement = $draft->getPlacement() ?? throw new \LogicException('Only a draft is published.');
        $waiting = $live->getUnappliedPlacement();
        if ($waiting !== null) {
            return $this->differ($placement, $waiting);
        }

        return $this->differ($placement, $menu) || $this->takenBy($menu->getId(), $placement) !== [];
    }

    /**
     * The store views whose header a live menu placed so shows, and does not show now
     *
     * @param int $menuId
     * @param MenuPlacementInterface $placement
     * @return list<int>
     */
    private function takenBy(int $menuId, MenuPlacementInterface $placement): array
    {
        return array_values(array_diff(
            $this->handover->taken($placement->getPlace(), $placement->getStoreIds(), true),
            $this->headers->storeIdsOf($menuId)
        ));
    }

    /**
     * Whether a placement names another place or other store views
     *
     * @param MenuPlacementInterface $placement
     * @param MenuInterface|MenuPlacementInterface $now
     * @return bool
     */
    private function differ(MenuPlacementInterface $placement, MenuInterface|MenuPlacementInterface $now): bool
    {
        return $placement->getPlace() !== $now->getPlace()
            || array_diff($placement->getStoreIds(), $now->getStoreIds()) !== []
            || array_diff($now->getStoreIds(), $placement->getStoreIds()) !== [];
    }
}
