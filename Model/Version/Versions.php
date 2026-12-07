<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Menu\MenuName;
use Hryvinskyi\MegaMenu\Model\Menu\MenuStampInterface;
use Hryvinskyi\MegaMenu\Model\Storage\Instant;
use Hryvinskyi\MegaMenu\Model\Write\MenuWritingInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeDiffInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\MenuVersionsInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\VersionEditingInterface;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Keeps a menu's draft and its campaigns
 *
 * A menu has exactly one draft, written with the menu: saving replaces its tree and never adds a second. A campaign
 * runs from its start up to, not including, its end, so its end comes after its start, and both are instants the
 * calendar and the clock have; it is named the way a menu is named; its changes are stored as given once they read
 * back, and a change that no longer fits the regular menu is passed over when it is applied.
 *
 * A campaign saved or deleted on a live menu changes which version is live at an instant now or ahead, so the change
 * is announced the way a publish is: the written menus of the store views it serves are written again and the next
 * instant at which they change is worked out again.
 */
class Versions implements MenuVersionsInterface, VersionEditingInterface
{
    /**
     * @param VersionLookupInterface $lookup
     * @param DraftStoreInterface $drafts
     * @param CampaignStoreInterface $campaigns
     * @param MenuRepositoryInterface $menus
     * @param MenuStampInterface $menuStore
     * @param TreeParserInterface $parser
     * @param TreeDiffInterface $diff
     * @param UtcClockInterface $clock
     * @param CurrentRegular $current
     * @param MenuName $names What a name must be
     * @param Instant $instants What an instant must be
     * @param LiveChanges $changes
     */
    public function __construct(
        private readonly VersionLookupInterface $lookup,
        private readonly DraftStoreInterface $drafts,
        private readonly CampaignStoreInterface $campaigns,
        private readonly MenuRepositoryInterface $menus,
        private readonly MenuStampInterface $menuStore,
        private readonly TreeParserInterface $parser,
        private readonly TreeDiffInterface $diff,
        private readonly UtcClockInterface $clock,
        private readonly CurrentRegular $current,
        private readonly MenuName $names,
        private readonly Instant $instants,
        private readonly LiveChanges $changes
    ) {
    }

    /**
     * @inheritDoc
     */
    public function get(int $versionId): VersionInterface
    {
        return $this->lookup->find($versionId)
            ?? throw new NoSuchEntityException(__('No version of a menu has the id %1.', $versionId));
    }

    /**
     * @inheritDoc
     */
    public function draftOf(int $menuId): VersionInterface
    {
        return $this->drafts->draftOf($menuId)
            ?? throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
    }

    /**
     * @inheritDoc
     */
    public function saveDraft(int $menuId, TreeInterface $tree, string $actor): VersionInterface
    {
        $this->drafts->replaceDraft($menuId, $this->parser->print($tree), $this->now(), $actor);
        $this->menuStore->touch($menuId, $actor);

        return $this->draftOf($menuId);
    }

    /**
     * @inheritDoc
     */
    public function unpublishedChanges(int $menuId): int
    {
        $regular = $this->current->of($menuId)?->getTree();
        $draft = $this->draftOf($menuId)->getTree();
        if ($regular === null || $draft === null) {
            return 0;
        }

        return $this->diff->between($regular, $draft)->count();
    }

    /**
     * @inheritDoc
     */
    public function saveCampaign(
        int $menuId,
        string $name,
        array $changes,
        string $startsAt,
        string $endsAt,
        string $actor,
        ?int $versionId = null
    ): VersionInterface {
        $this->checkPeriod($startsAt, $endsAt);
        $name = $this->checkedName($name);
        $stored = $this->parser->printChanges($changes);
        $this->parser->parseChanges($stored);
        $this->menus->get($menuId);
        $now = $this->now();
        if ($versionId === null) {
            $versionId = $this->campaigns->insertCampaign($menuId, $name, $stored, $startsAt, $endsAt, $now, $actor);
        } else {
            $this->campaignOf($menuId, $versionId);
            $this->campaigns->updateCampaign($versionId, $name, $stored, $startsAt, $endsAt, $now, $actor);
        }
        $this->announceOfLive($menuId);

        return $this->get($versionId);
    }

    /**
     * @inheritDoc
     */
    public function deleteCampaign(int $versionId): void
    {
        $menuId = $this->lookup->find($versionId)?->getMenuId();
        $this->campaigns->deleteCampaign($versionId);
        if ($menuId !== null) {
            $this->announceOfLive($menuId);
        }
    }

    /**
     * @inheritDoc
     */
    public function listOf(int $menuId): array
    {
        return $this->lookup->listOf($menuId);
    }

    /**
     * Refuse a period that is not two instants the calendar and the clock have, the end after the start
     *
     * @param string $startsAt
     * @param string $endsAt
     * @return void
     * @throws InputException
     */
    private function checkPeriod(string $startsAt, string $endsAt): void
    {
        if (!$this->instants->isInstant($startsAt) || !$this->instants->isInstant($endsAt)) {
            throw new InputException(__(
                'A campaign starts and ends at an instant of the calendar written as "%1".',
                Instant::FORMAT
            ));
        }
        if ($endsAt <= $startsAt) {
            throw new InputException(__('A campaign ends after it starts.'));
        }
    }

    /**
     * Get a campaign's name as it is kept, the name rule of a menu being the name rule of a campaign
     *
     * @param string $typed
     * @return string
     * @throws InputException When the name is nothing but spaces, or longer than a name may be
     */
    private function checkedName(string $typed): string
    {
        try {
            return $this->names->checked($typed);
        } catch (MenuRefusedException $refusal) {
            throw new InputException(
                __(
                    'A campaign is named with 1 to %1 characters once the spaces around it are taken off.',
                    MenuName::MAX_LENGTH
                ),
                $refusal
            );
        }
    }

    /**
     * Tell the shop that what is live of a menu may have changed, for a menu that is live
     *
     * Saving or deleting a campaign changes which version is live at instants that may be now or ahead, so the store
     * views the menu serves are written again the way they are after a publish: the written menus follow what is
     * live, and the next instant at which they change is worked out again. A menu that is not live shows nowhere.
     *
     * @param int $menuId
     * @return void
     */
    private function announceOfLive(int $menuId): void
    {
        if ($this->current->isLive($menuId)) {
            $this->changes->announce($menuId, MenuWritingInterface::SWITCHED, []);
        }
    }

    /**
     * Refuse a version that is not a campaign of the menu
     *
     * @param int $menuId
     * @param int $versionId
     * @return void
     * @throws NoSuchEntityException
     */
    private function campaignOf(int $menuId, int $versionId): void
    {
        $version = $this->lookup->find($versionId);
        if ($version === null
            || $version->getMenuId() !== $menuId
            || $version->getKind() !== VersionInterface::KIND_CAMPAIGN
        ) {
            throw new NoSuchEntityException(__('The menu %1 has no campaign with the id %2.', $menuId, $versionId));
        }
    }

    /**
     * The current instant in UTC, as the tables keep it
     *
     * @return string
     */
    private function now(): string
    {
        return $this->clock->now()->format(Instant::FORMAT);
    }
}
