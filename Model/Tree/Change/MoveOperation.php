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
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;

/**
 * Moves a part among its siblings: `to` is its new position, from 0; a position past the end makes it the last
 *
 * The part stays under the same holder, so it stays in a place its kind may stand in.
 */
class MoveOperation implements ChangeOperationInterface
{
    private const CODE = 'move';
    private const POSITION = 'to';

    /**
     * @param FieldChecker $fields
     * @param TreeEditor $editor
     */
    public function __construct(
        private readonly FieldChecker $fields,
        private readonly TreeEditor $editor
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
        $this->fields->onlyFields($arguments, [self::POSITION], $path);
        $this->fields->required($arguments, self::POSITION, $path);
        $this->fields->number($arguments, self::POSITION, 0, PHP_INT_MAX, $path);
    }

    /**
     * @inheritDoc
     */
    public function apply(TreeInterface $tree, PartInterface $part, ValuesInterface $arguments): TreeInterface
    {
        $holder = $tree->parentOf($part->getId());
        $siblings = $holder === null ? $tree->getParts() : $holder->getChildren();
        $others = array_values(array_filter(
            $siblings,
            static fn (PartInterface $sibling): bool => $sibling->getId() !== $part->getId()
        ));
        array_splice($others, min($arguments->number(self::POSITION), count($others)), 0, [$part]);

        return $this->editor->withChildren($tree, $holder, $others);
    }
}
