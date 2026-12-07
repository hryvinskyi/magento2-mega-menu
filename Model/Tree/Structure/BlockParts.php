<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

use Hryvinskyi\MegaMenu\Model\Block\BlockKinds;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\KindDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Tree\PartKindInterface;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;

/**
 * Every kind of block, as the tree parser sees it: a block stands in a column, its children stand in the block, and
 * its own kind checks its fields and decides which children it takes
 *
 * A block's fields are written in the order they were read, and its list of children only when it has some.
 */
class BlockParts implements PartKindInterface
{
    /**
     * The one place a block of any kind stands in
     */
    public const PLACE = Place::Column;

    /**
     * @param BlockKinds $blocks
     */
    public function __construct(private readonly BlockKinds $blocks)
    {
    }

    /**
     * Whether a kind of block has this code
     *
     * @param string $code
     * @return bool
     */
    public function has(string $code): bool
    {
        return $this->blocks->has($code);
    }

    /**
     * @inheritDoc
     */
    public function getFieldOrder(): ?array
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function checkPlace(ValuesInterface $values, Place $place, int $depth, string $path): void
    {
        if ($place !== self::PLACE) {
            throw new InvalidTreeException(__('A block stands in a column.'), $path);
        }
    }

    /**
     * @inheritDoc
     */
    public function placeOfChildren(ValuesInterface $values): ?Place
    {
        return Place::Block;
    }

    /**
     * @inheritDoc
     */
    public function holdsParts(ValuesInterface $values): bool
    {
        return false;
    }

    /**
     * @inheritDoc
     */
    public function check(PartInterface $part, string $path): void
    {
        $this->blocks->get($part->getKind())->check($part, $path);
    }

    /**
     * Get what every kind of block the shop has says about itself
     *
     * @return list<KindDescriptionInterface> A kind that describes itself as nothing is left out
     */
    public function describeAll(): array
    {
        return $this->blocks->describeAll();
    }
}
