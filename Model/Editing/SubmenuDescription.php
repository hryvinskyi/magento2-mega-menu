<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\SubmenuDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;

/**
 * What one shape of submenu says about itself
 */
class SubmenuDescription implements SubmenuDescriptionInterface
{
    /**
     * @var list<Place>
     */
    private readonly array $places;

    /**
     * @var list<string>
     */
    private readonly array $requiredFields;

    /**
     * @var list<string>
     */
    private readonly array $startingChildren;

    /**
     * @param string $code
     * @param string $label
     * @param array<array-key,Place> $places
     * @param int|null $maxDepth
     * @param array<array-key,string> $requiredFields
     * @param Place|null $placeOfChildren
     * @param array<array-key,string> $startingChildren
     */
    public function __construct(
        private readonly string $code,
        private readonly string $label,
        array $places = [],
        private readonly ?int $maxDepth = null,
        array $requiredFields = [],
        private readonly ?Place $placeOfChildren = null,
        array $startingChildren = []
    ) {
        $this->places = array_values($places);
        $this->requiredFields = array_values($requiredFields);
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
    public function getPlaces(): array
    {
        return $this->places;
    }

    /**
     * @inheritDoc
     */
    public function getMaxDepth(): ?int
    {
        return $this->maxDepth;
    }

    /**
     * @inheritDoc
     */
    public function getRequiredFields(): array
    {
        return $this->requiredFields;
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
    public function getStartingChildren(): array
    {
        return $this->startingChildren;
    }
}
