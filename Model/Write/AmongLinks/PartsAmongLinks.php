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

/**
 * The kinds of part that stand among links, by code: each part is replaced by the entries its kind yields
 *
 * Filled through the container configuration (argument `writers`); a module adds a kind with an item of its own.
 * A part of a kind no member writes fails loudly: the tree parser took it, so a member is missing.
 */
class PartsAmongLinks implements LinksWriterInterface
{
    /**
     * @var array<string, AmongLinksInterface>
     */
    private array $writers = [];

    /**
     * @param array<array-key,AmongLinksInterface> $writers each found by its own code
     */
    public function __construct(array $writers = [])
    {
        foreach ($writers as $writer) {
            $this->writers[$writer->getCode()] = $writer;
        }
    }

    /**
     * @inheritDoc
     * @throws \InvalidArgumentException When no member writes a part's kind
     */
    public function entries(array $parts, WriteContextInterface $context): array
    {
        $entries = [];
        foreach ($parts as $part) {
            $entries = [...$entries, ...$this->writerOf($part)->entries($part, $context, $this)];
        }

        return $entries;
    }

    /**
     * The member that writes a part's kind
     *
     * @param PartInterface $part
     * @return AmongLinksInterface
     * @throws \InvalidArgumentException When no member writes it
     */
    private function writerOf(PartInterface $part): AmongLinksInterface
    {
        return $this->writers[$part->getKind()] ?? throw new \InvalidArgumentException(
            sprintf('No writer of parts among links is registered as "%s".', $part->getKind())
        );
    }
}
