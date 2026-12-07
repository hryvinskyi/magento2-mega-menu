<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\AmongLinks;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * Writes a level of links as a reader of that level alone needs it, with every kind it has nothing cheaper for
 * written as it always is
 *
 * A kind named here (argument `writers`, each member found by its own code) replaces the writer of that kind for
 * this level. Every other kind, this module's and another module's alike, is written by the writers of the whole
 * menu, so a kind nobody thought of here is still written rather than refused.
 */
class TopLevelOnly implements LinksWriterInterface
{
    /**
     * @var array<string, AmongLinksInterface>
     */
    private array $writers = [];

    /**
     * @param LinksWriterInterface $parts Writes every kind no member here replaces
     * @param array<array-key,AmongLinksInterface> $writers each found by its own code
     */
    public function __construct(private readonly LinksWriterInterface $parts, array $writers = [])
    {
        foreach ($writers as $writer) {
            $this->writers[$writer->getCode()] = $writer;
        }
    }

    /**
     * @inheritDoc
     */
    public function entries(array $parts, WriteContextInterface $context): array
    {
        $entries = [];
        foreach ($parts as $part) {
            $writer = $this->writers[$part->getKind()] ?? null;
            $written = $writer === null
                ? $this->parts->entries([$part], $context)
                : $writer->entries($part, $context, $this->parts);
            $entries = [...$entries, ...$written];
        }

        return $entries;
    }
}
