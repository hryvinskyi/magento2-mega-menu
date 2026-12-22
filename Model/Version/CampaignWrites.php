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
use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Storage\Instant;
use Hryvinskyi\MegaMenu\Model\Storage\TransactionInterface;
use Hryvinskyi\MegaMenu\Model\Write\MenuWritingInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Exception\StaleDraftException;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Stores and deletes a menu's campaigns, and tells the shop when what is live of the menu may have changed
 *
 * A campaign is stored with the menu's row locked inside one transaction, so two saves of one campaign run one after
 * the other: the second reads what the first wrote. A replacement made against a revision the campaign no longer
 * holds is refused, because someone else saved it meanwhile; one that names no revision replaces it whatever it
 * holds. Each replacement leaves the campaign one revision on. Changes are stored as given once they read back.
 *
 * A campaign saved or deleted on a live menu changes which version is live at an instant now or ahead, so the change
 * is announced the way a publish is: the written menus of the store views it serves are written again and the next
 * instant at which they change is worked out again. A menu that is not live shows nowhere.
 */
class CampaignWrites
{
    /**
     * @param CampaignStoreInterface $campaigns
     * @param VersionLookupInterface $lookup
     * @param TransactionInterface $transaction
     * @param MenuLockInterface $menuLocks
     * @param TreeParserInterface $parser
     * @param UtcClockInterface $clock
     * @param CurrentRegular $current
     * @param LiveChanges $changes
     */
    public function __construct(
        private readonly CampaignStoreInterface $campaigns,
        private readonly VersionLookupInterface $lookup,
        private readonly TransactionInterface $transaction,
        private readonly MenuLockInterface $menuLocks,
        private readonly TreeParserInterface $parser,
        private readonly UtcClockInterface $clock,
        private readonly CurrentRegular $current,
        private readonly LiveChanges $changes
    ) {
    }

    /**
     * Store a campaign of a menu, new or in place of one of its campaigns
     *
     * @param int $menuId
     * @param int|null $versionId The campaign to replace; null for a new one
     * @param string $name The name as it is kept
     * @param list<ChangeInterface> $changes
     * @param string|null $startsAt Null for a campaign without dates
     * @param string|null $endsAt Null for a campaign without dates
     * @param string $actor
     * @param int|null $revision The revision the caller read the campaign at; null to replace it whatever it holds
     * @param string|null $note Null keeps the note the campaign has; a new one has none then
     * @return int The campaign's id
     * @throws InvalidTreeException When a change does not read back from its stored form; nothing is stored
     * @throws NoSuchEntityException When the menu is not there, or the campaign is not one of its own
     * @throws StaleDraftException When the campaign no longer holds the revision given; nothing is stored
     */
    public function save(
        int $menuId,
        ?int $versionId,
        string $name,
        array $changes,
        ?string $startsAt,
        ?string $endsAt,
        string $actor,
        ?int $revision,
        ?string $note = null
    ): int {
        $stored = $this->checkedChanges($changes);

        return $this->withLock(
            $menuId,
            fn (): int => $this->saveLocked(
                $menuId,
                $versionId,
                $name,
                $stored,
                $startsAt,
                $endsAt,
                $actor,
                $revision,
                $note
            )
        );
    }

    /**
     * Compute changes only once the menu is locked. Read back the saved revision before releasing the lock.
     *
     * @param int $menuId
     * @param int|null $versionId
     * @param string $name
     * @param callable():list<ChangeInterface> $changes
     * @param string|null $startsAt
     * @param string|null $endsAt
     * @param string $actor
     * @param int|null $revision
     * @param string|null $note Null keeps the note the campaign has; a new one has none then
     * @return VersionInterface
     * @throws StaleDraftException
     * @throws NoSuchEntityException
     * @throws InvalidTreeException
     */
    public function saveFromTree(
        int $menuId,
        ?int $versionId,
        string $name,
        callable $changes,
        ?string $startsAt,
        ?string $endsAt,
        string $actor,
        ?int $revision,
        ?string $note = null
    ): VersionInterface {
        if ($versionId !== null && $revision === null) {
            throw new StaleDraftException(
                __('The campaign %1 has been saved by someone else since it was read.', $versionId)
            );
        }

        return $this->withLock(
            $menuId,
            fn (): VersionInterface => $this->campaignOf($menuId, $this->saveLocked(
                $menuId,
                $versionId,
                $name,
                $this->checkedChanges($changes()),
                $startsAt,
                $endsAt,
                $actor,
                $revision,
                $note
            ))
        );
    }

    /**
     * Only store changes the parser can read back.
     *
     * @param list<ChangeInterface> $changes
     * @return string
     * @throws InvalidTreeException
     */
    private function checkedChanges(array $changes): string
    {
        $stored = $this->parser->printChanges($changes);
        $this->parser->parseChanges($stored);

        return $stored;
    }

    /**
     * Serialize saves on the menu row and announce a successful write after the transaction.
     *
     * @template T
     * @param int $menuId
     * @param callable():T $write
     * @return T
     * @throws NoSuchEntityException
     */
    private function withLock(int $menuId, callable $write): mixed
    {
        $result = $this->transaction->run(function () use ($menuId, $write) {
            if (!$this->menuLocks->lock($menuId)) {
                throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
            }

            return $write();
        });
        $this->announceOfLive($menuId);

        return $result;
    }

    /**
     * Delete a campaign; one that is gone already is left alone
     *
     * @param int $versionId
     * @return void
     */
    public function delete(int $versionId): void
    {
        $menuId = $this->lookup->find($versionId)?->getMenuId();
        $this->campaigns->deleteCampaign($versionId);
        if ($menuId !== null) {
            $this->announceOfLive($menuId);
        }
    }

    /**
     * Store inside the transaction, the menu's row locked first
     *
     * @param int $menuId
     * @param int|null $versionId
     * @param string $name
     * @param string $stored The changes in their stored form
     * @param string|null $startsAt
     * @param string|null $endsAt
     * @param string $actor
     * @param int|null $revision
     * @param string|null $note
     * @return int
     * @throws NoSuchEntityException
     * @throws StaleDraftException
     */
    private function saveLocked(
        int $menuId,
        ?int $versionId,
        string $name,
        string $stored,
        ?string $startsAt,
        ?string $endsAt,
        string $actor,
        ?int $revision,
        ?string $note
    ): int {
        $now = $this->clock->now()->format(Instant::FORMAT);
        if ($versionId === null) {
            return $this->campaigns->insertCampaign(
                $menuId,
                $name,
                $stored,
                $startsAt,
                $endsAt,
                $now,
                $actor,
                $note ?? ''
            );
        }
        $campaign = $this->campaignOf($menuId, $versionId);
        if ($revision !== null && $revision !== $campaign->getRevision()) {
            throw new StaleDraftException(
                __('The campaign %1 has been saved by someone else since it was read.', $versionId)
            );
        }
        $this->campaigns->updateCampaign(
            $versionId,
            $name,
            $stored,
            $startsAt,
            $endsAt,
            $now,
            $actor,
            $campaign->getRevision() + 1,
            $note ?? $campaign->getNote()
        );

        return $versionId;
    }

    /**
     * A campaign of the menu, refused when the version is not one
     *
     * @param int $menuId
     * @param int $versionId
     * @return VersionInterface
     * @throws NoSuchEntityException
     */
    private function campaignOf(int $menuId, int $versionId): VersionInterface
    {
        $version = $this->lookup->find($versionId);
        if ($version === null
            || $version->getMenuId() !== $menuId
            || $version->getKind() !== VersionInterface::KIND_CAMPAIGN
        ) {
            throw new NoSuchEntityException(__('The menu %1 has no campaign with the id %2.', $menuId, $versionId));
        }

        return $version;
    }

    /**
     * Tell the shop that what is live of a menu may have changed, for a menu that is live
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
}
