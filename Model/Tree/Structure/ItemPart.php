<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

use Hryvinskyi\MegaMenu\Model\Editing\CommonFields;
use Hryvinskyi\MegaMenu\Model\Editing\DesignFields;
use Hryvinskyi\MegaMenu\Model\Editing\FieldGroups;
use Hryvinskyi\MegaMenu\Model\Tree\Check\FieldChecker;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldChoiceInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\KindDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\SubmenuDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\FieldDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\LinkKindInterface;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;
use Hryvinskyi\MegaMenuApi\Api\Tree\StructuralKindInterface;
use Hryvinskyi\MegaMenuApi\Api\Tree\SubmenuStructureInterface;

/**
 * An item: one entry of the bar or of a dropdown, a link and what opens under it
 *
 * What opens under it, and so what it holds and where it may open, is the submenu its `sub` field names. A new item
 * is a title that leads nowhere and opens nothing, which the person then points somewhere; the shapes a submenu may
 * take, and the fields each of them needs, come from the pool of submenus rather than from this kind.
 */
class ItemPart implements StructuralKindInterface
{
    /**
     * The code an item's `k` field names
     */
    public const CODE = 'item';

    /**
     * The glyph a screen draws an item's rows with
     */
    private const ICON = 'label';

    private const SUBMENU = 'sub';
    private const DEFAULT_SUBMENU = 'none';
    private const FIELDS = ['t', 'link', 'sub', 'w', 'badge', 'hl', 'cond', 'hide', 'src'];
    private const NO_LINK = 'none';
    private const LINKS = ['cat', 'cms', 'url', self::NO_LINK];
    private const TAB_SOURCES = ['cat', 'root'];
    private const FULL_WIDTH = 'full';
    private const WIDTHS = [self::FULL_WIDTH];
    private const BADGE_LENGTH = 40;
    private const PLACES = [Place::TopLevel, Place::Dropdown];

    /**
     * @param FieldChecker $fields
     * @param SubmenuStructures $submenus
     * @param FieldDescriptionFactoryInterface $descriptions
     * @param KindDescriptionFactoryInterface $kinds
     * @param CommonFields $common
     * @param FieldGroups $groups
     * @param DesignFields $design
     */
    public function __construct(
        private readonly FieldChecker $fields,
        private readonly SubmenuStructures $submenus,
        private readonly FieldDescriptionFactoryInterface $descriptions,
        private readonly KindDescriptionFactoryInterface $kinds,
        private readonly CommonFields $common,
        private readonly FieldGroups $groups,
        private readonly DesignFields $design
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
        if (!in_array($place, self::PLACES, true)) {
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
        $this->fields->reference($values, 'link', self::LINKS, $path);
        $this->fields->oneOf($values, 'w', self::WIDTHS, $path);
        $this->fields->text($values, 'badge', self::BADGE_LENGTH, $path);
        $this->fields->flag($values, 'hl', $path);
        $this->fields->rule($values, 'cond', $path);
        $this->fields->screens($values, 'hide', $path);
        $this->fields->reference($values, 'src', self::TAB_SOURCES, $path);
    }

    /**
     * @inheritDoc
     */
    public function describe(): ?KindDescriptionInterface
    {
        $link = $this->groups->titleAndLink();
        $submenu = (string)__('Submenu');
        $emphasis = $this->groups->emphasis();

        return $this->kinds->kind(
            self::CODE,
            (string)__('Item'),
            self::ICON,
            [
                $this->descriptions->titles('t', (string)__('Title'), $link, fallbackField: 'link'),
                $this->descriptions->reference('link', (string)__('Leads to'), $link, self::LINKS, true),
                $this->descriptions->choice(
                    self::SUBMENU,
                    (string)__('Opens'),
                    $submenu,
                    $this->submenuChoices()
                ),
                $this->descriptions->choice('w', (string)__('Width of what opens'), $submenu, [
                    $this->descriptions->option(self::FULL_WIDTH, (string)__('The whole page')),
                ]),
                $this->descriptions->reference(
                    'src',
                    (string)__('Categories the tabs come from'),
                    $submenu,
                    self::TAB_SOURCES
                ),
                $this->descriptions->text('badge', (string)__('Badge'), $emphasis, self::BADGE_LENGTH),
                $this->descriptions->flag('hl', (string)__('Stands out'), $emphasis),
                ...$this->common->whenShown(),
            ],
            self::PLACES,
            null,
            [
                'link' => [LinkKindInterface::KIND_FIELD => self::NO_LINK],
                self::SUBMENU => self::DEFAULT_SUBMENU,
            ],
            [],
            self::SUBMENU,
            $this->design->ofItem(self::SUBMENU, $this->panels())
        );
    }

    /**
     * The codes of the shapes of submenu that open a panel
     *
     * @return list<string>
     */
    private function panels(): array
    {
        $panels = [];
        foreach ($this->submenus->describeAll() as $submenu) {
            if ($submenu->getPlaceOfChildren() === Place::Panel) {
                $panels[] = $submenu->getCode();
            }
        }

        return $panels;
    }

    /**
     * The shapes of submenu an item may open, as the shapes themselves describe them
     *
     * @return list<FieldChoiceInterface>
     */
    private function submenuChoices(): array
    {
        return array_map(
            fn (SubmenuDescriptionInterface $submenu): FieldChoiceInterface => $this->descriptions->option(
                $submenu->getCode(),
                $submenu->getLabel()
            ),
            $this->submenus->describeAll()
        );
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
