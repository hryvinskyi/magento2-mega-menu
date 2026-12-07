<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\DifferenceInterface;

/**
 * Creates what two trees of a menu differ in; it creates and computes nothing else
 */
interface TreeDifferenceFactoryInterface
{
    /**
     * A difference between two trees
     *
     * @param list<string> $added
     * @param list<string> $removed
     * @param list<string> $moved
     * @param list<string> $changed
     * @return DifferenceInterface
     */
    public function difference(array $added, array $removed, array $moved, array $changed): DifferenceInterface;
}
