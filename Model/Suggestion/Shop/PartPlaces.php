<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Shop;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;

/** Where in a menu a part stands, in the words a person would point at it with */
class PartPlaces
{
    /**
     * Get the item of the bar a part stands under
     *
     * @param TreeInterface $tree
     * @param string $partId
     * @return PartInterface|null Itself for an item of the bar; null for a part the tree does not have
     */
    public function itemOf(TreeInterface $tree, string $partId): ?PartInterface
    {
        $part = $tree->find($partId);
        while ($part !== null && ($holder = $tree->parentOf($part->getId())) !== null) {
            $part = $holder;
        }

        return $part;
    }

    /**
     * Count the columns of the panel up to the one a part stands in
     *
     * @param TreeInterface $tree
     * @param string $partId
     * @return int From 1; 0 for a part that stands in no column
     */
    public function columnOf(TreeInterface $tree, string $partId): int
    {
        $part = $tree->find($partId);
        while ($part !== null && $part->getKind() !== 'col') {
            $part = $tree->parentOf($part->getId());
        }
        $columns = 0;
        foreach ($part === null ? [] : $tree->parentOf($part->getId())?->getChildren() ?? [] as $column) {
            $columns++;
            if ($column->getId() === $part?->getId()) {
                return $columns;
            }
        }

        return 0;
    }

    /**
     * Find the first list of links that every visitor sees
     *
     * @param iterable<PartInterface> $parts Looked through with everything inside them, in the order they are shown
     * @return PartInterface|null
     */
    public function firstList(iterable $parts): ?PartInterface
    {
        foreach ($parts as $part) {
            if ($part->getValues()->has('cond') || $part->getValues()->has('hide')) {
                continue;
            }
            $found = $part->getKind() === 'links' ? $part : $this->firstList($part->getChildren());
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }
}
