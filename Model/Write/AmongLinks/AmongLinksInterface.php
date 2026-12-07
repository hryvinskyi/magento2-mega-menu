<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\AmongLinks;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;

/**
 * How one kind of part that stands among links — at the top level and in a dropdown — is written
 *
 * Members fill the pool `PartsAmongLinks` (argument `writers`), each found by its own code, the kind of part it
 * writes. A kind that stands among links is registered twice: as a structural kind of the tree, so the parser takes
 * it, and here, so the builder writes it.
 */
interface AmongLinksInterface
{
    /**
     * Get the kind of part this member writes, as the `k` field of a part names it
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * The entries a part of this kind yields; none when it is left out
     *
     * @param PartInterface $part
     * @param WriteContextInterface $context
     * @param LinksWriterInterface $links writes the parts that stand among links inside this one
     * @return list<WrittenEntryInterface>
     */
    public function entries(PartInterface $part, WriteContextInterface $context, LinksWriterInterface $links): array;
}
