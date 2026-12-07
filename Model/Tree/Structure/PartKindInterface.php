<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * What the tree parser asks of the kind of a part: where it may stand, what it holds, whether its fields are right
 */
interface PartKindInterface
{
    /**
     * Get the order the kind's fields are written in
     *
     * @return list<string>|null Field names; null keeps the order the fields were read in
     */
    public function getFieldOrder(): ?array;

    /**
     * Refuse a part of this kind, with these fields, standing in a place it may not stand in
     *
     * @param ValuesInterface $values
     * @param Place $place
     * @param int $depth How many parts stand above it
     * @param string $path The place of the part in the document
     * @return void
     * @throws InvalidTreeException Naming $path, or a field of it
     */
    public function checkPlace(ValuesInterface $values, Place $place, int $depth, string $path): void;

    /**
     * Get the place the part's children stand in
     *
     * @param ValuesInterface $values
     * @return Place|null Null when a part of this kind, with these fields, holds no part
     */
    public function placeOfChildren(ValuesInterface $values): ?Place;

    /**
     * Whether a part of this kind, with these fields, is a container: its list of children is written even when empty
     *
     * @param ValuesInterface $values
     * @return bool
     */
    public function holdsParts(ValuesInterface $values): bool;

    /**
     * Refuse a part of this kind whose fields, or children, are not right
     *
     * @param PartInterface $part
     * @param string $path The place of the part in the document
     * @return void
     * @throws InvalidTreeException Naming $path, or a place inside it
     */
    public function check(PartInterface $part, string $path): void;
}
