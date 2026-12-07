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
 * The writers of what opens under an item, by the value of its `sub` field; an item without one opens nothing
 *
 * Filled through the container configuration (argument `writers`). A value no member writes fails loudly: the tree
 * parser took it, so a member is missing.
 */
class SubmenuWriters
{
    private const SUBMENU = 'sub';
    private const NONE = 'none';

    /**
     * @var array<string, SubmenuWriterInterface>
     */
    private array $writers = [];

    /**
     * @param array<array-key,SubmenuWriterInterface> $writers each found by its own code
     */
    public function __construct(array $writers = [])
    {
        foreach ($writers as $writer) {
            $this->writers[$writer->getCode()] = $writer;
        }
    }

    /**
     * What opens under an item, written by the member its `sub` field names
     *
     * @param PartInterface $item
     * @param WriteContextInterface $context
     * @param LinksWriterInterface $links
     * @return WrittenSubmenuInterface|null
     * @throws \InvalidArgumentException When no member writes the item's `sub`
     */
    public function write(
        PartInterface $item,
        WriteContextInterface $context,
        LinksWriterInterface $links
    ): ?WrittenSubmenuInterface {
        $code = $item->getValues()->text(self::SUBMENU, self::NONE);
        $writer = $this->writers[$code]
            ?? throw new \InvalidArgumentException(sprintf('No submenu writer is registered as "%s".', $code));

        return $writer->write($item, $context, $links);
    }
}
