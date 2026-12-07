<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\Submenu;

use Hryvinskyi\MegaMenu\Model\Write\AmongLinks\LinksWriterInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;

/**
 * Writes what opens under an item, for one value of the item's `sub` field
 *
 * Members fill the pool `SubmenuWriters` (argument `writers`), each found by its own code, the value of `sub` it
 * writes — the same values the tree's pool of submenu structures is keyed by.
 */
interface SubmenuWriterInterface
{
    /**
     * Get the value of `sub` this member writes
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * What opens under the item
     *
     * @param PartInterface $item
     * @param WriteContextInterface $context
     * @param LinksWriterInterface $links writes the parts that stand among links under the item
     * @return WrittenSubmenuInterface|null Null when nothing opens under it, or nothing is left in what would
     */
    public function write(
        PartInterface $item,
        WriteContextInterface $context,
        LinksWriterInterface $links
    ): ?WrittenSubmenuInterface;
}
