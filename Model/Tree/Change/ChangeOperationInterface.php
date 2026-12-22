<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Change;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * One thing a campaign's change can do to a tree
 *
 * Operations fill the pool of operations (`ChangeOperations`, argument `operations`), each found by its code, which
 * a stored change names in its `op` field. Each operation decides for itself when the tree no longer has what its
 * change needs, and passes the change over then.
 */
interface ChangeOperationInterface
{
    /**
     * Get the operation's code, as a stored change names it
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * Refuse arguments the operation does not take
     *
     * @param ValuesInterface $arguments the stored change without its operation and its part's identifier
     * @param string $path the place of the change among the stored changes
     * @return void
     * @throws InvalidTreeException Naming $path, or an argument of it
     */
    public function checkArguments(ValuesInterface $arguments, string $path): void;

    /**
     * Apply a change to a tree
     *
     * @param TreeInterface $tree
     * @param ChangeInterface $change a change of this operation
     * @return TreeInterface a new tree, or the tree given when the change finds nothing to apply to; the tree given
     *     is left as it is
     * @throws InvalidTreeException When the change would leave a part invalid for its kind or its place
     */
    public function apply(TreeInterface $tree, ChangeInterface $change): TreeInterface;
}
