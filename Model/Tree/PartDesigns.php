<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenu\Model\Tree\Check\PartDesignChecker;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;

/**
 * Keeps a part's own design, the field `ds` of any part, apart from the fields its kind checks
 *
 * The kind checks the part without it; the design is checked against the kind's design fields and kept as the last
 * of the part's own fields, or left out when it is empty.
 */
class PartDesigns
{
    /**
     * The field a part's own design is kept under
     */
    public const FIELD = 'ds';

    /**
     * @param PartDesignChecker $checker
     * @param ValuesReader $reader
     * @param TreePartsFactoryInterface $factory
     */
    public function __construct(
        private readonly PartDesignChecker $checker,
        private readonly ValuesReader $reader,
        private readonly TreePartsFactoryInterface $factory
    ) {
    }

    /**
     * Get the part with its own design checked and kept, or the part as it is when the design is empty
     *
     * @param PartInterface $part checked by its kind, without its own design
     * @param mixed $design the stored design, as it was read
     * @param Place|null $place where the part stands; null when that is not known
     * @param string $path the place of the part in the document
     * @return PartInterface
     * @throws InvalidTreeException
     */
    public function withDesign(PartInterface $part, mixed $design, ?Place $place, string $path): PartInterface
    {
        $checked = $this->checker->check($part->getKind(), $design, $place, $path . '.' . self::FIELD);
        if ($checked === []) {
            return $part;
        }
        $values = $this->reader->read($part->getValues()->toArray() + [self::FIELD => $checked], $path);

        return $this->factory->part($part->getId(), $part->getKind(), $values, $part->getChildren());
    }
}
