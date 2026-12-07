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
 * An item with nothing under it: a plain link, wherever an item may stand
 */
class NoSubmenu implements SubmenuStructureInterface
{
    private const CODE = 'none';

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
        return true;
    }

    /**
     * @inheritDoc
     */
    public function placeOfChildren(): ?Place
    {
        return null;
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
        return $this->kinds->submenu(self::CODE, (string)__('Nothing'), Place::cases());
    }
}
