<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Change;

use Hryvinskyi\MegaMenu\Model\Tree\PartDesigns;
use Hryvinskyi\MegaMenu\Model\Tree\PartFields;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\PartKinds;
use Hryvinskyi\MegaMenu\Model\Tree\TreeEditor;
use Hryvinskyi\MegaMenu\Model\Tree\TreePartsFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * Gives some of a part's own fields new values, and checks the part again as its kind does
 *
 * Its identifier, its kind, its children and its submenu cannot be set: those decide the shape of the tree, and a
 * change that keeps the shape keeps every part in a place its kind may stand in. A field set to null is taken away.
 * A part's own design is set whole: the new one replaces the old, and is checked wherever the part may stand. The
 * change is passed over when its part is no longer in the tree.
 */
class SetOperation implements ChangeOperationInterface
{
    /**
     * The fields a set cannot change, because they decide the shape of the tree
     */
    public const UNSETTABLE = ['id', 'k', 'kids', 'sub'];

    private const CODE = 'set';

    /**
     * @param PartKinds $kinds
     * @param PartFields $fields
     * @param TreePartsFactoryInterface $factory
     * @param TreeEditor $editor
     * @param PartDesigns $designs
     */
    public function __construct(
        private readonly PartKinds $kinds,
        private readonly PartFields $fields,
        private readonly TreePartsFactoryInterface $factory,
        private readonly TreeEditor $editor,
        private readonly PartDesigns $designs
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
        foreach ($arguments->keys() as $key) {
            if (in_array($key, self::UNSETTABLE, true)) {
                throw new InvalidTreeException(__('A change cannot set "%1".', $key), $path . '.' . $key);
            }
        }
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
        $kind = $this->kinds->of($part->getKind())
            ?? throw new InvalidTreeException(__('No kind of part is registered as "%1".', $part->getKind()), '');
        $fields = array_filter(
            array_replace($part->getValues()->toArray(), $change->getValues()->toArray()),
            static fn (mixed $value): bool => $value !== null
        );
        $design = $fields[PartDesigns::FIELD] ?? null;
        unset($fields[PartDesigns::FIELD]);
        $values = $this->fields->read($fields, $kind, $part->getId());
        $changed = $this->factory->part($part->getId(), $part->getKind(), $values, $part->getChildren());
        $kind->check($changed, $part->getId());

        return $this->editor->withPart(
            $tree,
            $this->designs->withDesign($changed, $design, null, $part->getId())
        );
    }
}
