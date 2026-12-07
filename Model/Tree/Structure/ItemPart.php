<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

use Hryvinskyi\MegaMenu\Model\Tree\Check\FieldChecker;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * An item: one entry of the bar or of a dropdown, a link and what opens under it
 *
 * What opens under it, and so what it holds and where it may open, is the submenu its `sub` field names.
 */
class ItemPart implements StructuralKindInterface
{
    private const CODE = 'item';
    private const SUBMENU = 'sub';
    private const DEFAULT_SUBMENU = 'none';
    private const FIELDS = ['t', 'link', 'sub', 'w', 'badge', 'hl', 'cond', 'hide', 'src'];
    private const BADGE_LENGTH = 40;

    /**
     * @param FieldChecker $fields
     * @param SubmenuStructures $submenus
     */
    public function __construct(
        private readonly FieldChecker $fields,
        private readonly SubmenuStructures $submenus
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
        return self::FIELDS;
    }

    /**
     * @inheritDoc
     */
    public function checkPlace(ValuesInterface $values, Place $place, int $depth, string $path): void
    {
        if ($place !== Place::TopLevel && $place !== Place::Dropdown) {
            throw new InvalidTreeException(__('An item stands in the bar or in a dropdown.'), $path);
        }
        $this->fields->oneOf($values, self::SUBMENU, $this->submenus->codes(), $path);
        if (!$this->submenuOf($values)->opensIn($place, $depth)) {
            throw new InvalidTreeException(
                __('An item here cannot open this kind of submenu.'),
                $path . '.' . self::SUBMENU
            );
        }
    }

    /**
     * @inheritDoc
     */
    public function placeOfChildren(ValuesInterface $values): ?Place
    {
        return $this->submenuOf($values)->placeOfChildren();
    }

    /**
     * @inheritDoc
     */
    public function holdsParts(ValuesInterface $values): bool
    {
        return $this->placeOfChildren($values) !== null;
    }

    /**
     * @inheritDoc
     */
    public function check(PartInterface $part, string $path): void
    {
        $values = $part->getValues();
        $this->fields->onlyFields($values, self::FIELDS, $path);
        $this->fields->oneOf($values, self::SUBMENU, $this->submenus->codes(), $path);
        $this->fields->required($values, 'link', $path);
        foreach ($this->submenuOf($values)->getRequiredFields() as $required) {
            $this->fields->required($values, $required, $path);
        }
        $this->fields->titles($values, 't', $path);
        $this->fields->reference($values, 'link', ['cat', 'cms', 'url', 'none'], $path);
        $this->fields->oneOf($values, 'w', ['full'], $path);
        $this->fields->text($values, 'badge', self::BADGE_LENGTH, $path);
        $this->fields->flag($values, 'hl', $path);
        $this->fields->rule($values, 'cond', $path);
        $this->fields->screens($values, 'hide', $path);
        $this->fields->reference($values, 'src', ['cat', 'root'], $path);
    }

    /**
     * The submenu the item's `sub` field names, none when it names none
     *
     * @param ValuesInterface $values
     * @return SubmenuStructureInterface
     */
    private function submenuOf(ValuesInterface $values): SubmenuStructureInterface
    {
        return $this->submenus->get($values->text(self::SUBMENU, self::DEFAULT_SUBMENU));
    }
}
