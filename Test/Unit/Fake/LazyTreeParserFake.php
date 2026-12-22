<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;

/**
 * The tree parser built the first time it is used, as the container's proxy builds it
 *
 * The parser reads changes through the operations, and the operations that put a part somewhere read the tree
 * through the parser, so one of them must be built late.
 */
class LazyTreeParserFake implements TreeParserInterface
{
    private ?TreeParserInterface $parser = null;

    /**
     * @param \Closure(): TreeParserInterface $build
     */
    public function __construct(private readonly \Closure $build)
    {
    }

    public function parse(string $json): TreeInterface
    {
        return $this->parser()->parse($json);
    }

    public function print(TreeInterface $tree): string
    {
        return $this->parser()->print($tree);
    }

    public function parseChanges(string $json): array
    {
        return $this->parser()->parseChanges($json);
    }

    public function printChanges(array $changes): string
    {
        return $this->parser()->printChanges($changes);
    }

    private function parser(): TreeParserInterface
    {
        return $this->parser ??= ($this->build)();
    }
}
