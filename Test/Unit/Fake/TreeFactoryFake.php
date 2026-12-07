<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Tree\Change;
use Hryvinskyi\MegaMenu\Model\Tree\Difference;
use Hryvinskyi\MegaMenu\Model\Tree\Part;
use Hryvinskyi\MegaMenu\Model\Tree\Tree;
use Hryvinskyi\MegaMenu\Model\Tree\TreeChangeFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Tree\TreeDifferenceFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Tree\TreePartsFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Tree\TreeValuesFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Tree\Values;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\DifferenceInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;

/**
 * Builds the module's own tree values, as the generated factories do in the shop
 */
class TreeFactoryFake implements
    TreePartsFactoryInterface,
    TreeValuesFactoryInterface,
    TreeChangeFactoryInterface,
    TreeDifferenceFactoryInterface
{
    public function emptyValues(): ValuesInterface
    {
        return new Values();
    }

    public function values(array $fields, array $objects, array $lists, ValuesInterface $empty): ValuesInterface
    {
        return (new Values())->withFields($fields, $objects, $lists, $empty);
    }

    public function part(string $id, string $kind, ValuesInterface $values, array $children): PartInterface
    {
        return new Part($id, $kind, $values, $children);
    }

    public function tree(array $parts): TreeInterface
    {
        return new Tree($parts);
    }

    public function change(string $operation, string $partId, ValuesInterface $arguments): ChangeInterface
    {
        return new Change($operation, $partId, $arguments);
    }

    public function difference(array $added, array $removed, array $moved, array $changed): DifferenceInterface
    {
        return new Difference($added, $removed, $moved, $changed);
    }
}
