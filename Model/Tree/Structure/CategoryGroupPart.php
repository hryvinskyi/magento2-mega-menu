<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

use Hryvinskyi\MegaMenu\Model\Write\CategoryGroupFields;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\KindDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;
use Hryvinskyi\MegaMenuApi\Api\Tree\StructuralKindInterface;

/**
 * A category group: among links — at the top level or in a dropdown, where it is replaced by the subcategories of
 * its category when the menu is written — or in a column, where its kind of block writes it
 *
 * It holds no parts; its fields are a category group's wherever it stands, and so is the description of them. A new
 * group is whole at once: it holds the subcategories of the store view's root category that have something to buy,
 * which the person narrows to a category of their own.
 */
class CategoryGroupPart implements StructuralKindInterface
{
    /**
     * The code a category group's `k` field names
     */
    public const CODE = 'cats';

    private const PLACES = [Place::TopLevel, Place::Dropdown, Place::Column];

    /** The category a new group starts with: the store view's root category */
    private const STARTING_CATEGORY = ['root' => ['k' => 'root']];

    /**
     * @param CategoryGroupFields $fields
     * @param KindDescriptionFactoryInterface $kinds
     */
    public function __construct(
        private readonly CategoryGroupFields $fields,
        private readonly KindDescriptionFactoryInterface $kinds
    ) {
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
        if (!in_array($place, self::PLACES, true)) {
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

    /**
     * @inheritDoc
     */
    public function describe(): ?KindDescriptionInterface
    {
        return $this->kinds->kind(
            self::CODE,
            (string)__('Category group'),
            CategoryGroupFields::ICON,
            $this->fields->describe(),
            self::PLACES,
            null,
            self::STARTING_CATEGORY + $this->fields->startingBlock(),
            [],
            null,
            $this->fields->describeDesign()
        );
    }
}
