<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

use Hryvinskyi\MegaMenu\Model\Write\CategoryGroupFields;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * A category group: among links — at the top level or in a dropdown, where it is replaced by the subcategories of
 * its category when the menu is written — or in a column, where its kind of block writes it
 *
 * It holds no parts; its fields are a category group's wherever it stands.
 */
class CategoryGroupPart implements StructuralKindInterface
{
    private const CODE = 'cats';

    /**
     * @param CategoryGroupFields $fields
     */
    public function __construct(private readonly CategoryGroupFields $fields)
    {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getFieldOrder(): ?array
    {
        return CategoryGroupFields::FIELDS;
    }

    /**
     * @inheritDoc
     */
    public function checkPlace(ValuesInterface $values, Place $place, int $depth, string $path): void
    {
        if ($place !== Place::TopLevel && $place !== Place::Dropdown && $place !== Place::Column) {
            throw new InvalidTreeException(
                __('A category group stands in the bar, in a dropdown or in a column.'),
                $path
            );
        }
    }

    /**
     * @inheritDoc
     */
    public function placeOfChildren(ValuesInterface $values): ?Place
    {
        return null;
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
        $this->fields->check($part->getValues(), $path);
    }
}
