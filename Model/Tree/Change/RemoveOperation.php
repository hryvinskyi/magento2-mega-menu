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
 * Removes a part, and every part inside it
 *
 * The change is passed over when the part is no longer in the tree.
 */
class RemoveOperation implements ChangeOperationInterface
{
    private const CODE = 'remove';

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
        $this->fields->onlyFields($arguments, [], $path);
    }

    /**
     * @inheritDoc
     */
    public function apply(TreeInterface $tree, ChangeInterface $change): TreeInterface
    {
        $partId = $change->getPartId();
        if ($tree->find($partId) === null) {
            return $tree;
        }
        $holder = $tree->parentOf($partId);
        $siblings = $holder === null ? $tree->getParts() : $holder->getChildren();

        return $this->editor->withChildren($tree, $holder, array_values(array_filter(
            $siblings,
            static fn (PartInterface $sibling): bool => $sibling->getId() !== $partId
        )));
    }
}
