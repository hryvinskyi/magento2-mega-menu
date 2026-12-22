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
 * A submenu of columns, opened only from the bar: a panel, or tabs that repeat the columns for each category
 *
 * The container configures one member per value of `sub`, with the wording it is read under, what an item given it
 * starts with, and the fields that value requires.
 */
class PanelSubmenu implements SubmenuStructureInterface
{
    private const PLACES = [Place::TopLevel];

    /**
     * @var list<string>
     */
    private readonly array $requiredFields;

    /**
     * @param KindDescriptionFactoryInterface $kinds
     * @param string $code the value of `sub`
     * @param string $label the wording an admin reads, translated where the container reads it
     * @param SubmenuStartInterface $start
     * @param array<array-key,string> $requiredFields
     */
    public function __construct(
        private readonly KindDescriptionFactoryInterface $kinds,
        private readonly string $code,
        private readonly string $label,
        private readonly SubmenuStartInterface $start,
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
        return in_array($place, self::PLACES, true);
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

    /**
     * @inheritDoc
     */
    public function describe(): ?SubmenuDescriptionInterface
    {
        return $this->kinds->submenu(
            $this->code,
            $this->label,
            self::PLACES,
            null,
            $this->requiredFields,
            Place::Panel,
            $this->start->parts()
        );
    }
}
