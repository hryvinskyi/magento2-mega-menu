<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\AmongLinks;

use Hryvinskyi\MegaMenu\Model\Write\LinkedEntryWriter;
use Hryvinskyi\MegaMenu\Model\Write\Submenu\SubmenuWriters;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;

/**
 * An item: one entry with what opens under it, or nothing when it is left out
 */
class ItemEntries implements AmongLinksInterface
{
    private const CODE = 'item';

    /**
     * @param LinkedEntryWriter $entries
     * @param SubmenuWriters $submenus
     */
    public function __construct(
        private readonly LinkedEntryWriter $entries,
        private readonly SubmenuWriters $submenus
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
    public function entries(PartInterface $part, WriteContextInterface $context, LinksWriterInterface $links): array
    {
        $entry = $this->entries->write(
            $part,
            $context,
            fn (): ?WrittenSubmenuInterface => $this->submenus->write($part, $context, $links)
        );

        return $entry === null ? [] : [$entry];
    }
}
