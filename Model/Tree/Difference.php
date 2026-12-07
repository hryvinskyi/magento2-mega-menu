<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\DifferenceInterface;

/**
 * The difference between two trees, immutable
 */
class Difference implements DifferenceInterface
{
    /**
     * @param list<string> $added
     * @param list<string> $removed
     * @param list<string> $moved
     * @param list<string> $changed
     */
    public function __construct(
        private readonly array $added = [],
        private readonly array $removed = [],
        private readonly array $moved = [],
        private readonly array $changed = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getAdded(): array
    {
        return $this->added;
    }

    /**
     * @inheritDoc
     */
    public function getRemoved(): array
    {
        return $this->removed;
    }

    /**
     * @inheritDoc
     */
    public function getMoved(): array
    {
        return $this->moved;
    }

    /**
     * @inheritDoc
     */
    public function getChanged(): array
    {
        return $this->changed;
    }

    /**
     * @inheritDoc
     */
    public function count(): int
    {
        return count($this->added) + count($this->removed) + count($this->moved) + count($this->changed);
    }
}
