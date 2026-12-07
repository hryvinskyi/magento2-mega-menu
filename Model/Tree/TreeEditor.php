<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;

/**
 * Makes a tree that differs from another in one place; the tree it starts from is left as it is
 *
 * Only the parts on the way down to the change are made again; every other part is shared by both trees.
 */
class TreeEditor
{
    /**
     * @param TreePartsFactoryInterface $factory
     */
    public function __construct(private readonly TreePartsFactoryInterface $factory)
    {
    }

    /**
     * A tree in which the part with the identifier of the one given is that one
     *
     * @param TreeInterface $tree
     * @param PartInterface $part
     * @return TreeInterface
     */
    public function withPart(TreeInterface $tree, PartInterface $part): TreeInterface
    {
        return $this->factory->tree($this->replace($tree->getParts(), $part));
    }

    /**
     * A tree in which a part holds these children, or in which the top level is these parts
     *
     * @param TreeInterface $tree
     * @param PartInterface|null $holder null for the top level
     * @param list<PartInterface> $children
     * @return TreeInterface
     */
    public function withChildren(TreeInterface $tree, ?PartInterface $holder, array $children): TreeInterface
    {
        if ($holder === null) {
            return $this->factory->tree($children);
        }

        return $this->withPart(
            $tree,
            $this->factory->part($holder->getId(), $holder->getKind(), $holder->getValues(), $children)
        );
    }

    /**
     * Parts with the one of the same identifier replaced, wherever it stands below them
     *
     * @param list<PartInterface> $parts
     * @param PartInterface $replacement
     * @return list<PartInterface>
     */
    private function replace(array $parts, PartInterface $replacement): array
    {
        return array_map(fn (PartInterface $part): PartInterface => $this->replaceIn($part, $replacement), $parts);
    }

    /**
     * A part, itself replaced or with the replacement made below it
     *
     * @param PartInterface $part
     * @param PartInterface $replacement
     * @return PartInterface
     */
    private function replaceIn(PartInterface $part, PartInterface $replacement): PartInterface
    {
        if ($part->getId() === $replacement->getId()) {
            return $replacement;
        }
        $children = $part->getChildren();
        $replaced = $this->replace($children, $replacement);
        if ($replaced === $children) {
            return $part;
        }

        return $this->factory->part($part->getId(), $part->getKind(), $part->getValues(), $replaced);
    }
}
