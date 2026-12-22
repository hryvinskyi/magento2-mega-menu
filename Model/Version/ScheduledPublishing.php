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
use Hryvinskyi\MegaMenu\Model\Storage\Instant;
use Hryvinskyi\MegaMenu\Model\Storage\TransactionInterface;
use Hryvinskyi\MegaMenu\Model\Write\MenuWritingInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\PublishRefusedException;
use Hryvinskyi\MegaMenuApi\Api\Exception\StaleDraftException;
use Hryvinskyi\MegaMenuApi\Api\Version\ReviewedPublishingScheduleInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Publishes a menu's draft at a set time, and takes such a publish away
 *
 * The clock is read with the menu locked. Only a future publish can be replaced or cancelled.
 * From its start a version belongs to the menu's history, even before the minute job applies its placement.
 *
 * A live menu's written menus record the next instant at which they change. Once a publish is set or taken away, the
 * change is announced the way a campaign's is, so the written menus are written again and that instant is worked
 * out again. A menu that is not live has no written menu to tell.
 */
class ScheduledPublishing implements ReviewedPublishingScheduleInterface
{
    /**
     * @param TransactionInterface $transaction
     * @param MenuLockInterface $menuLocks
     * @param MenuStampInterface $menuStamp
     * @param VersionLookupInterface $versions
     * @param ScheduledStoreInterface $scheduled
     * @param DraftToPublish $drafts
     * @param PublishTime $time
     * @param CurrentRegular $current
     * @param LiveChanges $changes
     * @param UtcClockInterface $clock
     * @param ClosedRequests $requests
     */
    public function __construct(
        private readonly TransactionInterface $transaction,
        private readonly MenuLockInterface $menuLocks,
        private readonly MenuStampInterface $menuStamp,
        private readonly VersionLookupInterface $versions,
        private readonly ScheduledStoreInterface $scheduled,
        private readonly DraftToPublish $drafts,
        private readonly PublishTime $time,
        private readonly CurrentRegular $current,
        private readonly LiveChanges $changes,
        private readonly UtcClockInterface $clock,
        private readonly ClosedRequests $requests
    ) {
    }

    /**
     * @inheritDoc
     */
    public function publishAt(
        int $menuId,
        \DateTimeImmutable $at,
        string $actor,
        string $note = '',
        ?int $revision = null
    ): VersionInterface {
        $versionId = $this->transaction->run(
            fn (): int => $this->scheduleLocked($menuId, $at, $actor, $note, $revision)
        );
        $this->rescheduled($menuId);

        return $this->versions->find($versionId)
            ?? throw new NoSuchEntityException(__('No version of a menu has the id %1.', $versionId));
    }

    /**
     * @inheritDoc
     */
    public function cancel(int $menuId, string $actor): void
    {
        $removed = $this->transaction->run(function () use ($menuId, $actor): int {
            $this->lock($menuId);
            $removed = $this->scheduled->deletePending($menuId, $this->clock->now()->format(Instant::FORMAT));
            if ($removed > 0) {
                $this->menuStamp->touch($menuId, $actor);
            }

            return $removed;
        });
        if ($removed > 0) {
            $this->rescheduled($menuId);
        }
    }

    /**
     * @inheritDoc
     */
    public function pendingOf(int $menuId): ?VersionInterface
    {
        return $this->scheduled->pendingOf($menuId, $this->clock->now()->format(Instant::FORMAT));
    }

    /**
     * Store the publish inside the transaction, the menu's row locked first
     *
     * @param int $menuId
     * @param \DateTimeImmutable $at
     * @param string $actor
     * @param string $note
     * @param int|null $revision
     * @return int The new version's id
     * @throws NoSuchEntityException
     * @throws PublishRefusedException
     * @throws StaleDraftException
     */
    private function scheduleLocked(
        int $menuId,
        \DateTimeImmutable $at,
        string $actor,
        string $note,
        ?int $revision
    ): int {
        $this->lock($menuId);
        $lockedAt = $this->clock->now();
        $checked = $this->drafts->read($menuId, $revision);
        $liveFrom = $this->time->ahead($at, $lockedAt);
        $now = $lockedAt->format(Instant::FORMAT);
        $this->scheduled->deletePending($menuId, $now);
        $draft = $this->drafts->of($checked, $now);
        $versionId = $this->scheduled->insertScheduled(
            $menuId,
            $draft['number'],
            $draft['tree'],
            $draft['design'],
            $draft['placement'],
            $liveFrom,
            $now,
            $actor,
            $note
        );
        $this->menuStamp->touch($menuId, $actor);
        $this->requests->draftPublished($menuId);

        return $versionId;
    }

    /**
     * Lock a menu's row
     *
     * @param int $menuId
     * @return void
     * @throws NoSuchEntityException When the menu does not exist
     */
    private function lock(int $menuId): void
    {
        if (!$this->menuLocks->lock($menuId)) {
            throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
        }
    }

    /**
     * Tell a live menu's written menus that the next instant at which they change may have moved
     *
     * @param int $menuId
     * @return void
     */
    private function rescheduled(int $menuId): void
    {
        if ($this->current->isLive($menuId)) {
            $this->changes->announce($menuId, MenuWritingInterface::SWITCHED, []);
        }
    }
}
