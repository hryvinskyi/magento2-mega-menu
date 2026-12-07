<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\AmongLinks;

use Hryvinskyi\MegaMenu\Model\Write\LinkedEntryWriter;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * An item written as its entry alone: nothing of what opens under it
 *
 * The same item as anywhere else — the same rules decide whether it is left out and under which title it is shown —
 * only what opens under it is not asked for. For a reader that shows the bar and nothing below it.
 */
class ItemWithoutSubmenu implements AmongLinksInterface
{
    private const CODE = 'item';

    /**
     * @param LinkedEntryWriter $entries
     */
    public function __construct(private readonly LinkedEntryWriter $entries)
    {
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
    public function entries(PartInterface $part, WriteContextInterface $context, LinksWriterInterface $links): array
    {
        $entry = $this->entries->write($part, $context);

        return $entry === null ? [] : [$entry];
    }
}
