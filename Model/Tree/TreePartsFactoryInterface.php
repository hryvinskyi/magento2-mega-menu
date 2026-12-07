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
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;

/**
 * Creates the parts of a menu's tree and the tree they stand in; it creates and computes nothing else
 */
interface TreePartsFactoryInterface
{
    /**
     * A part
     *
     * @param string $id
     * @param string $kind
     * @param ValuesInterface $values
     * @param list<PartInterface> $children
     * @return PartInterface
     */
    public function part(string $id, string $kind, ValuesInterface $values, array $children): PartInterface;

    /**
     * A tree of these top-level parts
     *
     * @param list<PartInterface> $parts
     * @return TreeInterface
     */
    public function tree(array $parts): TreeInterface;
}
