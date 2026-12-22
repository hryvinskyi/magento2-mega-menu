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
use Hryvinskyi\MegaMenu\Model\Menu\MenuStampInterface;
use Hryvinskyi\MegaMenu\Model\Menu\Placing;
use Hryvinskyi\MegaMenu\Model\Storage\Instant;
use Hryvinskyi\MegaMenu\Model\Storage\TransactionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\NothingToPublishException;
use Hryvinskyi\MegaMenuApi\Api\Exception\StaleDraftException;
use Hryvinskyi\MegaMenuApi\Api\Version\ReviewedPublishingInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Makes a menu's draft live now as its next regular version, its tree and its Design, and places the menu where the
 * draft places it
 *
 * Everything happens in one transaction that first locks the menu's row, so two publishes of one menu run one after
 * the other: the second sees the first's version, and either numbers its own after it or finds nothing to publish.
 * The reviewed revision is checked before a pending publication is removed to release its number.
 * The new version goes live at the instant the clock tells once the
 * row is held, so of two publishes the one numbered later never goes live earlier. The menu is placed where the
 * draft places it, the way placing it does: a menu for the header takes the header of every store view it serves and
 * gives back the header of every store view it no longer serves. The replaced versions beyond the number the shop
 * keeps are removed, and so is a request to publish the draft. Once the transaction has committed, the change is
 * announced with the store views whose header changed hands. The draft stays as it was, equal to what is live.
 */
class Publishing implements ReviewedPublishingInterface
{
    /**
     * The reason announced when a menu was published
     */
    public const PUBLISHED = 'published';

    /**
     * @param TransactionInterface $transaction
     * @param MenuLockInterface $menuLocks
     * @param MenuStampInterface $menuStamp
     * @param VersionLookupInterface $versions
     * @param DraftToPublish $drafts
     * @param RegularStoreInterface $regulars
     * @param ScheduledStoreInterface $scheduled
     * @param Placing $placing
     * @param KeptVersions $kept
     * @param LiveChanges $changes
     * @param UtcClockInterface $clock
     * @param ClosedRequests $requests
     */
    public function __construct(
        private readonly TransactionInterface $transaction,
        private readonly MenuLockInterface $menuLocks,
        private readonly MenuStampInterface $menuStamp,
        private readonly VersionLookupInterface $versions,
        private readonly DraftToPublish $drafts,
        private readonly RegularStoreInterface $regulars,
        private readonly ScheduledStoreInterface $scheduled,
        private readonly Placing $placing,
        private readonly KeptVersions $kept,
        private readonly LiveChanges $changes,
        private readonly UtcClockInterface $clock,
        private readonly ClosedRequests $requests
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws NoSuchEntityException When the menu does not exist
     */
    public function publish(
        int $menuId,
        string $actor,
        string $note = '',
        ?int $revision = null
    ): VersionInterface {
        [$versionId, $changed] = $this->transaction->run(
            fn (): array => $this->publishLocked($menuId, $actor, $note, $revision)
        );
        $this->changes->announce($menuId, self::PUBLISHED, $changed);

        return $this->versions->find($versionId)
            ?? throw new NoSuchEntityException(__('No version of a menu has the id %1.', $versionId));
    }

    /**
     * Publish inside the transaction, the menu's row locked first
     *
     * @param int $menuId
     * @param string $actor
     * @param string $note
     * @param int|null $revision
     * @return array{int, list<int>} The new version's id and the store views whose header changed hands
     * @throws NoSuchEntityException
     * @throws NothingToPublishException
     * @throws StaleDraftException
     */
    private function publishLocked(int $menuId, string $actor, string $note, ?int $revision): array
    {
        if (!$this->menuLocks->lock($menuId)) {
            throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
        }
        $now = $this->clock->now()->format(Instant::FORMAT);
        $checked = $this->drafts->read($menuId, $revision);
        $this->scheduled->deletePending($menuId, $now);
        $due = $this->scheduled->dueBy($now, $menuId);
        $draft = $this->drafts->of($checked, $now);
        $versionId = $this->regulars->insertRegular(
            $menuId,
            $draft['number'],
            $draft['tree'],
            $draft['design'],
            $now,
            $now,
            $actor,
            $note
        );
        $this->menuStamp->touch($menuId, $actor);
        $changed = $this->placing->apply($menuId, $draft['placement'], true, $actor);
        foreach ($due as $superseded) {
            $this->scheduled->markApplied($superseded->getId(), $now);
        }
        $this->kept->removeBeyondKept($menuId, $now);
        $this->requests->draftPublished($menuId);

        return [$versionId, $changed];
    }
}
