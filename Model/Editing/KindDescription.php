<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\KindDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;

/**
 * What a kind of part says about itself
 */
class KindDescription implements KindDescriptionInterface
{
    /**
     * @var list<FieldDescriptionInterface>
     */
    private readonly array $fields;

    /**
     * @var list<Place>
     */
    private readonly array $places;

    /**
     * @var list<FieldDescriptionInterface>
     */
    private readonly array $designFields;

    /**
     * @var list<string>
     */
    private readonly array $startingChildren;

    /**
     * @param string $code
     * @param string $label
     * @param string $icon
     * @param array<array-key,FieldDescriptionInterface> $fields
     * @param array<array-key,Place> $places
     * @param Place|null $placeOfChildren
     * @param array<string,mixed> $startingValues
     * @param array<array-key,string> $startingChildren
     * @param string|null $submenuField
     * @param array<array-key,FieldDescriptionInterface> $designFields
     */
    public function __construct(
        private readonly string $code,
        private readonly string $label,
        private readonly string $icon = '',
        array $fields = [],
        array $places = [],
        private readonly ?Place $placeOfChildren = null,
        private readonly array $startingValues = [],
        array $startingChildren = [],
        private readonly ?string $submenuField = null,
        array $designFields = []
    ) {
        $this->fields = array_values($fields);
        $this->designFields = array_values($designFields);
        $this->places = array_values($places);
        $this->startingChildren = array_values($startingChildren);
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * @inheritDoc
     */
    public function getIcon(): string
    {
        return $this->icon;
    }

    /**
     * @inheritDoc
     */
    public function getFields(): array
    {
        return $this->fields;
    }

    /**
     * @inheritDoc
     */
    public function getDesignFields(): array
    {
        return $this->designFields;
    }

    /**
     * @inheritDoc
     */
    public function getPlaces(): array
    {
        return $this->places;
    }

    /**
     * @inheritDoc
     */
    public function getPlaceOfChildren(): ?Place
    {
        return $this->placeOfChildren;
    }

    /**
     * @inheritDoc
     */
    public function getSubmenuField(): ?string
    {
        return $this->submenuField;
    }

    /**
     * @inheritDoc
     */
    public function getStartingValues(): array
    {
        return $this->startingValues;
    }

    /**
     * @inheritDoc
     */
    public function getStartingChildren(): array
    {
        return $this->startingChildren;
    }
}
