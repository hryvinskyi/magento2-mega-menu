<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

/**
 * Every kind of part a tree may hold, by the code its `k` field names: the structural kinds, then the kinds of block
 */
class PartKinds
{
    /**
     * @var array<string, StructuralKindInterface>
     */
    private array $structural = [];

    /**
     * @param BlockParts $blocks
     * @param array<array-key,StructuralKindInterface> $structural each found by its own code
     */
    public function __construct(
        private readonly BlockParts $blocks,
        array $structural = []
    ) {
        foreach ($structural as $kind) {
            $this->structural[$kind->getCode()] = $kind;
        }
    }

    /**
     * Get the kind of part a code names
     *
     * @param string $code
     * @return PartKindInterface|null Null when no kind has the code
     */
    public function of(string $code): ?PartKindInterface
    {
        if (isset($this->structural[$code])) {
            return $this->structural[$code];
        }

        return $this->blocks->has($code) ? $this->blocks : null;
    }
}
