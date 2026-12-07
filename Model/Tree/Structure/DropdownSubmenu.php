<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\SubmenuDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;
use Hryvinskyi\MegaMenuApi\Api\Tree\SubmenuStructureInterface;

/**
 * A dropdown: a list of items and of whatever else may stand among items, opened from the bar or from a dropdown
 *
 * Dropdowns nest at most three deep, the one opened from the bar included.
 */
class DropdownSubmenu implements SubmenuStructureInterface
{
    private const CODE = 'drop';
    private const MAX_DEPTH = 3;

    /**
     * @param KindDescriptionFactoryInterface $kinds
     */
    public function __construct(private readonly KindDescriptionFactoryInterface $kinds)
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
    public function opensIn(Place $place, int $depth): bool
    {
        return $depth < self::MAX_DEPTH;
    }

    /**
     * @inheritDoc
     */
    public function placeOfChildren(): ?Place
    {
        return Place::Dropdown;
    }

    /**
     * @inheritDoc
     */
    public function getRequiredFields(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function describe(): ?SubmenuDescriptionInterface
    {
        return $this->kinds->submenu(
            self::CODE,
            (string)__('A dropdown'),
            Place::cases(),
            self::MAX_DEPTH,
            [],
            Place::Dropdown
        );
    }
}
