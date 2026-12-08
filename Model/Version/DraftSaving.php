<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuStampInterface;
use Hryvinskyi\MegaMenu\Model\Storage\Instant;
use Hryvinskyi\MegaMenu\Model\Storage\TransactionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\StaleDraftException;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Replaces the tree of a menu's draft, against the revision whoever saves read it at
 *
 * Everything happens in one transaction that first locks the menu's row, so two saves of one draft run one after
 * the other: the second reads what the first wrote and is refused, instead of reading the revision before the
 * first save and finding it still there. The revision the draft is left at is read inside that turn too, so the
 * answer is what the next save must name. A save that names no revision replaces the draft whatever it holds,
 * which is how the shop's own work — an import, a command — saves one.
 *
 * Nothing a visitor sees changes: a draft is not live, so no written menu is stored again and no cached page is
 * thrown away. Only the menu's stamp follows, recording who changed it and when.
 */
class DraftSaving
{
    /**
     * @param TransactionInterface $transaction
     * @param MenuLockInterface $menuLocks
     * @param DraftStoreInterface $drafts
     * @param MenuStampInterface $menuStamp
     * @param TreeParserInterface $parser
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly TransactionInterface $transaction,
        private readonly MenuLockInterface $menuLocks,
        private readonly DraftStoreInterface $drafts,
        private readonly MenuStampInterface $menuStamp,
        private readonly TreeParserInterface $parser,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * Save a menu's draft
     *
     * @param int $menuId
     * @param TreeInterface $tree
     * @param string $actor Who saves it
     * @param int|null $revision The revision the caller read the draft at; null to replace it whatever it holds
     * @return VersionInterface The draft, at the revision the next save must name
     * @throws NoSuchEntityException When the menu, or its draft, is not there
     * @throws StaleDraftException When the draft no longer holds the revision given; nothing is stored
     */
    public function save(int $menuId, TreeInterface $tree, string $actor, ?int $revision = null): VersionInterface
    {
        $stored = $this->parser->print($tree);

        return $this->transaction->run(
            fn (): VersionInterface => $this->saveLocked($menuId, $stored, $actor, $revision)
        );
    }

    /**
     * Save inside the transaction, the menu's row locked first
     *
     * @param int $menuId
     * @param string $stored The tree in its stored form
     * @param string $actor
     * @param int|null $revision
     * @return VersionInterface
     * @throws NoSuchEntityException
     * @throws StaleDraftException
     */
    private function saveLocked(int $menuId, string $stored, string $actor, ?int $revision): VersionInterface
    {
        if (!$this->menuLocks->lock($menuId)) {
            throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
        }
        $draft = $this->draftOf($menuId);
        if ($revision !== null && $revision !== $draft->getRevision()) {
            throw new StaleDraftException(
                __('The draft of menu %1 has been saved by someone else since it was read.', $menuId)
            );
        }
        $this->drafts->replaceDraft(
            $menuId,
            $stored,
            $this->clock->now()->format(Instant::FORMAT),
            $actor,
            $draft->getRevision() + 1
        );
        $this->menuStamp->touch($menuId, $actor);

        return $this->draftOf($menuId);
    }

    /**
     * The draft of a menu that has one
     *
     * @param int $menuId
     * @return VersionInterface
     * @throws NoSuchEntityException
     */
    private function draftOf(int $menuId): VersionInterface
    {
        return $this->drafts->draftOf($menuId)
            ?? throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
    }
}
