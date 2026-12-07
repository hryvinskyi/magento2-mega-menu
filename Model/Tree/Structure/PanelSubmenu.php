<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

/**
 * A submenu of columns, opened only from the bar: a panel, or tabs that repeat the columns for each category
 *
 * The container configures one member per value of `sub`, with the fields that value requires.
 */
class PanelSubmenu implements SubmenuStructureInterface
{
    /**
     * @var list<string>
     */
    private readonly array $requiredFields;

    /**
     * @param string $code the value of `sub`
     * @param array<array-key,string> $requiredFields
     */
    public function __construct(
        private readonly string $code,
        array $requiredFields = []
    ) {
        $this->requiredFields = array_values($requiredFields);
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
    public function opensIn(Place $place, int $depth): bool
    {
        return $place === Place::TopLevel;
    }

    /**
     * @inheritDoc
     */
    public function placeOfChildren(): ?Place
    {
        return Place::Panel;
    }

    /**
     * @inheritDoc
     */
    public function getRequiredFields(): array
    {
        return $this->requiredFields;
    }
}
