<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

/**
 * An item with nothing under it: a plain link, wherever an item may stand
 */
class NoSubmenu implements SubmenuStructureInterface
{
    private const CODE = 'none';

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
}
