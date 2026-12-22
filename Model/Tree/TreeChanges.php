<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\TreeChangesInterface;
use Hryvinskyi\MegaMenu\Model\Tree\Change\ChangeOperations;

/**
 * Lays a campaign's changes over a tree, in order
 *
 * A campaign lies over whatever the regular menu is while it runs, and that menu may have changed since the
 * campaign was saved. So a change is passed over, never refused, when its operation is no longer registered, when
 * its operation finds nothing in the tree to apply it to, or when it would leave a part invalid for its kind or its
 * place: a campaign must never break the regular menu it lies over. A part taken out by one change and put back by the
 * next is replaced: when it cannot be put back, both are passed over and the regular menu's part stays. What an operation needs from the tree is the
 * operation's to decide: a part to set, move or remove must be there, a part to add must not be.
 */
class TreeChanges implements TreeChangesInterface
{
    /**
     * @param ChangeOperations $operations
     */
    public function __construct(private readonly ChangeOperations $operations)
    {
    }

    /**
     * @inheritDoc
     */
    public function apply(TreeInterface $tree, array $changes): TreeInterface
    {
        $beforeReplacing = null;
        foreach ($changes as $at => $change) {
            $partId = $change->getPartId();
            $changed = $this->applied($tree, $change);
            $isGone = $changed->find($partId) === null;
            if ($beforeReplacing !== null) {
                $changed = $isGone ? $beforeReplacing : $changed;
                $beforeReplacing = null;
            } elseif ($isGone && $tree->find($partId) !== null && $this->concerns($changes[$at + 1] ?? null, $partId)) {
                $beforeReplacing = $tree;
            }
            $tree = $changed;
        }

        return $tree;
    }

    /**
     * The tree with one change made, or the tree itself when the change is passed over
     *
     * @param TreeInterface $tree
     * @param ChangeInterface $change
     * @return TreeInterface
     */
    private function applied(TreeInterface $tree, ChangeInterface $change): TreeInterface
    {
        if (!$this->operations->has($change->getOperation())) {
            return $tree;
        }
        try {
            return $this->operations->get($change->getOperation())->apply($tree, $change);
        } catch (InvalidTreeException) {
            return $tree;
        }
    }

    /**
     * Whether a change is made to a part
     *
     * @param ChangeInterface|null $change
     * @param string $partId
     * @return bool
     */
    private function concerns(?ChangeInterface $change, string $partId): bool
    {
        return $change?->getPartId() === $partId;
    }
}
