<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer\Read;

use Hryvinskyi\MegaMenu\Model\Block\BlockKinds;

/**
 * What a part of an export file does without the references it holds: a block keeps itself without those its kind
 * lists as optional, and any other part, or a block without a reference it needs, goes with everything inside it
 */
class PartNeeds
{
    private const PART_KIND = 'k';

    /**
     * @param BlockKinds $blocks
     */
    public function __construct(private readonly BlockKinds $blocks)
    {
    }

    /**
     * Whether a part is a block
     *
     * @param array<array-key,mixed> $part
     * @return bool
     */
    public function isBlock(array $part): bool
    {
        $kind = $part[self::PART_KIND] ?? null;

        return is_string($kind) && $this->blocks->has($kind);
    }

    /**
     * Get the reference fields a part keeps itself without
     *
     * @param array<array-key,mixed> $part
     * @return list<string> None for a part that is no block
     */
    public function optional(array $part): array
    {
        $kind = $part[self::PART_KIND] ?? null;

        return is_string($kind) && $this->blocks->has($kind) ? $this->blocks->get($kind)->getOptionalReferences() : [];
    }
}
