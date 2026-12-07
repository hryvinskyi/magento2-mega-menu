<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\HeaderHandover;
use Hryvinskyi\MegaMenu\Model\Menu\HeaderSlotsInterface;
use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuStampInterface;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Storage\TransactionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\NothingToPublishException;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeDiffInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Makes a menu's draft live as its next regular version
 *
 * Everything happens in one transaction that first locks the menu's row, so two publishes of one menu run one after
 * the other: the second sees the first's version, and either numbers its own after it or finds nothing to publish.
 * The draft is refused when a regular version is in effect and the draft does not differ from it; a menu never
 * published is published even with an empty draft. The new version goes live now. A menu for the header takes the
 * header of every store view it serves, and the replaced versions beyond the number the shop keeps are removed.
 * Once the transaction has committed, the change is announced with the store views whose header changed hands. The
 * draft stays as it was, equal to what is live.
 */
class Publishing implements PublishingInterface
{
    /**
     * The reason announced when a menu was published
     */
    public const PUBLISHED = 'published';

    private const INSTANT = 'Y-m-d H:i:s';

    /**
     * @param TransactionInterface $transaction
     * @param MenuLockInterface $menuLocks
     * @param MenuStampInterface $menuStamp
     * @param MenuRepositoryInterface $menus
     * @param VersionLookupInterface $versions
     * @param DraftStoreInterface $drafts
     * @param RegularStoreInterface $regulars
     * @param TreeParserInterface $parser
     * @param TreeDiffInterface $diff
     * @param LiveVersionRule $rule
     * @param HeaderHandover $handover
     * @param HeaderSlotsInterface $slots
     * @param KeptVersions $kept
     * @param LiveChanges $changes
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly TransactionInterface $transaction,
        private readonly MenuLockInterface $menuLocks,
        private readonly MenuStampInterface $menuStamp,
        private readonly MenuRepositoryInterface $menus,
        private readonly VersionLookupInterface $versions,
        private readonly DraftStoreInterface $drafts,
        private readonly RegularStoreInterface $regulars,
        private readonly TreeParserInterface $parser,
        private readonly TreeDiffInterface $diff,
        private readonly LiveVersionRule $rule,
        private readonly HeaderHandover $handover,
        private readonly HeaderSlotsInterface $slots,
        private readonly KeptVersions $kept,
        private readonly LiveChanges $changes,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws NoSuchEntityException When the menu does not exist
     */
    public function publish(int $menuId, string $actor, string $note = ''): VersionInterface
    {
        [$versionId, $changed] = $this->transaction->run(
            fn (): array => $this->publishLocked($menuId, $actor, $note)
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
     * @return array{int, list<int>} The new version's id and the store views whose header changed hands
     * @throws NoSuchEntityException
     * @throws NothingToPublishException
     */
    private function publishLocked(int $menuId, string $actor, string $note): array
    {
        if (!$this->menuLocks->lock($menuId)) {
            throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
        }
        $menu = $this->menus->get($menuId);
        $now = $this->clock->now()->format(self::INSTANT);
        $regulars = $this->regulars->regularsOf($menuId);
        $draft = $this->drafts->draftOf($menuId)?->getTree()
            ?? throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
        $live = $this->rule->regularInEffect($regulars, $now)?->getTree();
        if ($live !== null && $this->diff->between($live, $draft)->count() === 0) {
            throw new NothingToPublishException(
                __('The draft of “%1” does not differ from what is live: nothing to publish.', $menu->getName())
            );
        }
        $versionId = $this->regulars->insertRegular(
            $menuId,
            $this->nextNumber($regulars),
            $this->parser->print($draft),
            $now,
            $now,
            $actor,
            $note
        );
        $this->menuStamp->touch($menuId, $actor);
        $changed = $this->slots->assign(
            $menuId,
            $this->handover->taken($menu->getPlace(), $menu->getStoreIds(), true)
        );
        $this->kept->removeBeyondKept($menuId, $now);

        return [$versionId, $changed];
    }

    /**
     * The number after the highest a menu's regular versions have
     *
     * @param list<VersionInterface> $regulars
     * @return int
     */
    private function nextNumber(array $regulars): int
    {
        $highest = 0;
        foreach ($regulars as $regular) {
            $highest = max($highest, (int)$regular->getNumber());
        }

        return $highest + 1;
    }
}
