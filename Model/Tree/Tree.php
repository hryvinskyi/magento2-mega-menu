<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;

/**
 * The tree of a menu's version, immutable; it indexes its parts once, when it is made
 */
class Tree implements TreeInterface
{
    /**
     * @var array<string, PartInterface> every part by its identifier, depth first
     */
    private array $parts = [];

    /**
     * @var array<string, PartInterface> the part that holds each part below the top level
     */
    private array $holders = [];

    /**
     * @param list<PartInterface> $topLevel
     */
    public function __construct(private readonly array $topLevel = [])
    {
        $this->index($topLevel, null);
    }

    /**
     * @inheritDoc
     */
    public function getParts(): array
    {
        return $this->topLevel;
    }

    /**
     * @inheritDoc
     */
    public function find(string $partId): ?PartInterface
    {
        return $this->parts[$partId] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function parentOf(string $partId): ?PartInterface
    {
        return $this->holders[$partId] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function getIds(): array
    {
        return array_map('strval', array_keys($this->parts));
    }

    /**
     * @inheritDoc
     */
    public function isEmpty(): bool
    {
        return $this->topLevel === [];
    }

    /**
     * Index parts and everything below them
     *
     * @param list<PartInterface> $parts
     * @param PartInterface|null $holder
     * @return void
     */
    private function index(array $parts, ?PartInterface $holder): void
    {
        foreach ($parts as $part) {
            $this->parts[$part->getId()] = $part;
            if ($holder !== null) {
                $this->holders[$part->getId()] = $holder;
            }
            $this->index($part->getChildren(), $part);
        }
    }
}
