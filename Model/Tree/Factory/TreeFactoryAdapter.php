<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Factory;

use Hryvinskyi\MegaMenu\Model\Tree\ChangeFactory;
use Hryvinskyi\MegaMenu\Model\Tree\DifferenceFactory;
use Hryvinskyi\MegaMenu\Model\Tree\PartFactory;
use Hryvinskyi\MegaMenu\Model\Tree\TreeFactory;
use Hryvinskyi\MegaMenu\Model\Tree\TreeChangeFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Tree\TreeDifferenceFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Tree\TreePartsFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Tree\TreeValuesFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Tree\ValuesFactory;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\DifferenceInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;

/**
 * Delegates to the generated factories of the tree's values
 *
 * Fields are handed to the values after they are created, never as a constructor argument: the generated factory
 * would read a nested `instance` or `argument` key of a stored document as wiring.
 */
class TreeFactoryAdapter implements
    TreePartsFactoryInterface,
    TreeValuesFactoryInterface,
    TreeChangeFactoryInterface,
    TreeDifferenceFactoryInterface
{
    /**
     * @param ValuesFactory $values
     * @param PartFactory $parts
     * @param TreeFactory $trees
     * @param ChangeFactory $changes
     * @param DifferenceFactory $differences
     */
    public function __construct(
        private readonly ValuesFactory $values,
        private readonly PartFactory $parts,
        private readonly TreeFactory $trees,
        private readonly ChangeFactory $changes,
        private readonly DifferenceFactory $differences
    ) {
    }

    /**
     * @inheritDoc
     */
    public function emptyValues(): ValuesInterface
    {
        return $this->values->create();
    }

    /**
     * @inheritDoc
     */
    public function values(array $fields, array $objects, array $lists, ValuesInterface $empty): ValuesInterface
    {
        return $this->values->create()->withFields($fields, $objects, $lists, $empty);
    }

    /**
     * @inheritDoc
     */
    public function part(string $id, string $kind, ValuesInterface $values, array $children): PartInterface
    {
        return $this->parts->create(['id' => $id, 'kind' => $kind, 'values' => $values, 'children' => $children]);
    }

    /**
     * @inheritDoc
     */
    public function tree(array $parts): TreeInterface
    {
        return $this->trees->create(['topLevel' => $parts]);
    }

    /**
     * @inheritDoc
     */
    public function change(string $operation, string $partId, ValuesInterface $arguments): ChangeInterface
    {
        return $this->changes->create(['operation' => $operation, 'partId' => $partId, 'values' => $arguments]);
    }

    /**
     * @inheritDoc
     */
    public function difference(array $added, array $removed, array $moved, array $changed): DifferenceInterface
    {
        return $this->differences->create([
            'added' => $added,
            'removed' => $removed,
            'moved' => $moved,
            'changed' => $changed,
        ]);
    }
}
