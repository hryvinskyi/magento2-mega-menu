<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenu\Model\Tree\Change\ChangeOperations;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\TreeChangesInterface;

/**
 * Lays a campaign's changes over a tree, in order
 *
 * A campaign lies over whatever the regular menu is while it runs, and that menu may have changed since the
 * campaign was saved. So a change is passed over, never refused, when its part is no longer in the tree, when its
 * operation is no longer registered, or when it would leave its part invalid for its kind: a campaign must never
 * break the regular menu it lies over.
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
        foreach ($changes as $change) {
            $part = $tree->find($change->getPartId());
            if ($part === null || !$this->operations->has($change->getOperation())) {
                continue;
            }
            try {
                $tree = $this->operations->get($change->getOperation())->apply($tree, $part, $change->getValues());
            } catch (InvalidTreeException) {
                continue;
            }
        }

        return $tree;
    }
}
