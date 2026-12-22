<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Change;

use Hryvinskyi\MegaMenu\Model\Tree\Check\FieldChecker;
use Hryvinskyi\MegaMenu\Model\Tree\TreeEditor;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;

/**
 * Moves a part: `to` is its new position, from 0, a position past the end making it the last; `in`, when given,
 * names the holder it moves under, `''` the top level of the menu
 *
 * Without `in` the part moves among its siblings, under the same holder, so it stays in a place its kind may stand
 * in. A part moved under another holder is read there as a stored menu is read, so a part that cannot stand there is
 * refused, and with it the change. The change is passed over when the part, or the holder it names, is no longer in
 * the tree.
 */
class MoveOperation implements ChangeOperationInterface
{
    private const CODE = 'move';
    private const POSITION = 'to';
    private const HOLDER = 'in';
    private const TOP_LEVEL = '';
    private const ID_LENGTH = 40;

    /**
     * @param FieldChecker $fields
     * @param TreeEditor $editor
     * @param StoredPlacing $placing
     */
    public function __construct(
        private readonly FieldChecker $fields,
        private readonly TreeEditor $editor,
        private readonly StoredPlacing $placing
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function checkArguments(ValuesInterface $arguments, string $path): void
    {
        $this->fields->onlyFields($arguments, [self::POSITION, self::HOLDER], $path);
        $this->fields->required($arguments, self::POSITION, $path);
        $this->fields->number($arguments, self::POSITION, 0, PHP_INT_MAX, $path);
        $this->fields->text($arguments, self::HOLDER, self::ID_LENGTH, $path);
    }

    /**
     * @inheritDoc
     */
    public function apply(TreeInterface $tree, ChangeInterface $change): TreeInterface
    {
        $part = $tree->find($change->getPartId());
        if ($part === null) {
            return $tree;
        }
        $arguments = $change->getValues();
        $position = $arguments->number(self::POSITION);
        $holder = $tree->parentOf($part->getId());
        $target = $arguments->text(self::HOLDER, $holder?->getId() ?? self::TOP_LEVEL);
        if ($target === ($holder?->getId() ?? self::TOP_LEVEL)) {
            return $this->amongSiblings($tree, $holder, $part, $position);
        }
        if ($target !== self::TOP_LEVEL && $tree->find($target) === null) {
            return $tree;
        }

        return $this->placing->relocate($tree, $part->getId(), $target, $position);
    }

    /**
     * The tree with a part moved among the children of its holder
     *
     * @param TreeInterface $tree
     * @param PartInterface|null $holder null for the top level
     * @param PartInterface $part
     * @param int $position
     * @return TreeInterface
     */
    private function amongSiblings(
        TreeInterface $tree,
        ?PartInterface $holder,
        PartInterface $part,
        int $position
    ): TreeInterface {
        $siblings = $holder === null ? $tree->getParts() : $holder->getChildren();
        $others = array_values(array_filter(
            $siblings,
            static fn (PartInterface $sibling): bool => $sibling->getId() !== $part->getId()
        ));
        array_splice($others, min($position, count($others)), 0, [$part]);

        return $this->editor->withChildren($tree, $holder, $others);
    }
}
