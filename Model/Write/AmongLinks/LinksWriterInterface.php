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
 * Writes the parts that stand among links — the bar, or a dropdown — into the entries they yield
 */
interface LinksWriterInterface
{
    /**
     * The entries the parts yield, in their order
     *
     * @param list<PartInterface> $parts
     * @param WriteContextInterface $context
     * @return list<WrittenEntryInterface>
     */
    public function entries(array $parts, WriteContextInterface $context): array;
}
