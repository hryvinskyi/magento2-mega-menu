<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu\Seed;

use Hryvinskyi\MegaMenuApi\Api\MenuSeedInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuSeedsInterface;

/**
 * The pool of what a new menu may start from, in the order an admin is offered them
 *
 * A module adds a seed with an item of its own in the pool's `seeds` argument; each seed is found by its own code,
 * the item name only lets another module replace or remove it.
 */
class MenuSeeds implements MenuSeedsInterface
{
    /**
     * @var list<MenuSeedInterface>
     */
    private readonly array $seeds;

    /**
     * @param array<array-key,MenuSeedInterface> $seeds
     */
    public function __construct(array $seeds = [])
    {
        $this->seeds = array_values($seeds);
    }

    /**
     * @inheritDoc
     */
    public function all(): array
    {
        return $this->seeds;
    }

    /**
     * Get the seed with a code
     *
     * @param string $code
     * @return MenuSeedInterface|null Null when no registered seed has the code
     */
    public function get(string $code): ?MenuSeedInterface
    {
        foreach ($this->seeds as $seed) {
            if ($seed->getCode() === $code) {
                return $seed;
            }
        }

        return null;
    }
}
