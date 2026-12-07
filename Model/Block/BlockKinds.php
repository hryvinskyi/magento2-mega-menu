<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Block;

use Hryvinskyi\MegaMenuApi\Api\BlockKindInterface;

/**
 * The kinds of block a column may hold, by code
 *
 * Filled through the container configuration (argument `kinds`); a module adds a kind with an item of its own.
 */
class BlockKinds
{
    /**
     * @var array<string, BlockKindInterface>
     */
    private array $kinds = [];

    /**
     * @param array<array-key,BlockKindInterface> $kinds each found by its own code
     */
    public function __construct(array $kinds = [])
    {
        foreach ($kinds as $kind) {
            $this->kinds[$kind->getCode()] = $kind;
        }
    }

    /**
     * Whether a kind has this code
     *
     * @param string $code
     * @return bool
     */
    public function has(string $code): bool
    {
        return isset($this->kinds[$code]);
    }

    /**
     * Get the kind with this code
     *
     * @param string $code
     * @return BlockKindInterface
     * @throws \InvalidArgumentException When no kind has the code
     */
    public function get(string $code): BlockKindInterface
    {
        return $this->kinds[$code]
            ?? throw new \InvalidArgumentException(sprintf('No kind of block is registered as "%s".', $code));
    }
}
