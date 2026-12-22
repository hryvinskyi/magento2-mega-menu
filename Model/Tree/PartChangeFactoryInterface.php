<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\FieldChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeChangeKind;

/**
 * Creates one change of a part between two trees; it creates and computes nothing else
 */
interface PartChangeFactoryInterface
{
    /**
     * A change of a part
     *
     * @param TreeChangeKind $kind
     * @param string $partId
     * @param string $holderId '' for a part of the bar
     * @param int $position counted from 0 among the parts its holder holds
     * @param list<FieldChangeInterface> $fields
     * @return TreeChangeInterface
     */
    public function partChange(
        TreeChangeKind $kind,
        string $partId,
        string $holderId,
        int $position,
        array $fields
    ): TreeChangeInterface;
}
