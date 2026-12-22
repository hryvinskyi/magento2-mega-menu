<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

use Hryvinskyi\Icons\Api\IconCatalogueInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldChoiceInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldConditionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\FieldDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;

/**
 * The fields of a part's own design, described once for every kind that has them
 *
 * An entry of the bar or of a dropdown takes colours, typography, padding at its sides and corners; an item takes
 * besides an icon or a picture beside its title and the design of the panel it opens. A column and the box of a
 * block take a background, padding, corners and a line; a block takes the design of its heading and of its links.
 * Every value is optional: a field left empty is the menu's.
 *
 * An icon is one of the menu's own, or one of an icon set the shop offers, whose code then stands beside its name.
 *
 * The choices are closed: sizes 12 to 20, weights 400, 600 and 700, letters as capitals or as typed, spacing from 0 to
 * 32, corners soft (6) or round (999 for an entry, a pill; 16 for a box). A choice written in digits is kept as a
 * number. Padding of a column or a box is one value for every side: `px`, which a stored `py` of the same value
 * follows.
 */
class DesignFields
{
    /**
     * The member of what an item shows beside its title that names the icon set its icon comes from
     */
    public const ICON_SET = 'set';

    private const SIZES = [12, 13, 14, 15, 16, 18, 20];
    private const SPACING = [0, 4, 8, 12, 16, 24, 32];
    private const SOFT = 6;
    private const ROUND_ENTRY = 999;
    private const ROUND_BOX = 16;
    private const ICON = 'icon';
    private const PICTURE = 'img';
    private const IN_RECORD = '';

    /**
     * @param FieldDescriptionFactoryInterface $fields
     * @param FieldGroups $groups
     * @param IconCatalogueInterface $iconSets
     */
    public function __construct(
        private readonly FieldDescriptionFactoryInterface $fields,
        private readonly FieldGroups $groups,
        private readonly IconCatalogueInterface $iconSets
    ) {
    }

    /**
     * The design of an entry of the bar or of a dropdown
     *
     * @param list<Place> $places where a screen shows the fields; empty for wherever the part stands
     * @return list<FieldDescriptionInterface>
     */
    public function ofEntry(array $places = []): array
    {
        $when = $places === [] ? null : $this->fields->condition($places);
        $colours = $this->groups->colours();
        $shape = $this->groups->spacingAndShape();

        return [
            $this->fields->colour('c', (string)__('Its own colour'), $colours, $when),
            $this->fields->colour('ch', (string)__('On hover'), $colours, $when),
            $this->fields->colour('bg', (string)__('Background'), $colours, $when),
            $this->fields->colour('bgh', (string)__('Background on hover'), $colours, $when),
            ...$this->typography($this->groups->typography(), $when),
            $this->spacing('px', (string)__('Padding at the sides'), $shape, $when),
            $this->corners(self::ROUND_ENTRY, $shape, $when),
        ];
    }

    /**
     * The design of an item: an entry's, what it shows beside its title, and the panel it opens from the bar
     *
     * @param string $submenuField the item's field naming what opens under it
     * @param list<string> $panels the submenus that open a panel
     * @return list<FieldDescriptionInterface>
     */
    public function ofItem(string $submenuField, array $panels): array
    {
        $beside = $this->groups->iconOrPicture();
        $withIcon = $this->fields->condition([], ['k' => [self::ICON]]);
        $panel = $this->groups->itsPanel();

        return [
            ...$this->ofEntry(),
            $this->fields->record('ic', (string)__('Beside the title'), $beside, [
                $this->fields->choice('k', (string)__('Beside the title'), self::IN_RECORD, [
                    $this->fields->option(self::ICON, (string)__('An icon')),
                    $this->fields->option(self::PICTURE, (string)__('A picture')),
                ], true),
                $this->fields->icon(
                    'v',
                    (string)__('Icon'),
                    self::IN_RECORD,
                    true,
                    $withIcon
                ),
                $this->fields->choice(
                    self::ICON_SET,
                    (string)__('Icon set'),
                    self::IN_RECORD,
                    $this->iconSets(),
                    false,
                    $withIcon
                ),
                $this->fields->picture(
                    'v',
                    (string)__('Picture, from the media gallery'),
                    self::IN_RECORD,
                    true,
                    $this->fields->condition([], ['k' => [self::PICTURE]])
                ),
                $this->fields->choice('pos', (string)__('Where'), self::IN_RECORD, [
                    $this->fields->option('before', (string)__('Before the title')),
                    $this->fields->option('above', (string)__('Above it')),
                ]),
            ]),
            $this->fields->record(
                'panel',
                (string)__('Its panel'),
                $panel,
                [
                    $this->fields->colour('bg', (string)__('Background'), self::IN_RECORD),
                    $this->spacing('px', (string)__('Padding at the sides'), self::IN_RECORD),
                    $this->spacing('gap', (string)__('Between the columns'), self::IN_RECORD),
                ],
                false,
                $this->fields->condition([Place::TopLevel], [$submenuField => $panels])
            ),
        ];
    }

    /**
     * The design of a column
     *
     * @return list<FieldDescriptionInterface>
     */
    public function ofColumn(): array
    {
        $shape = $this->groups->spacingAndShape();

        return [
            $this->fields->colour('bg', (string)__('Background'), $this->groups->colours()),
            $this->spacing('px', (string)__('Padding, on every side'), $shape),
            $this->spacing('gap', (string)__('Between its blocks'), $shape),
            $this->corners(self::ROUND_BOX, $shape),
            $this->fields->flag('line', (string)__('A line before it'), $shape),
        ];
    }

    /**
     * The design of a block: its heading, its links, and its box
     *
     * @param bool $heading whether the block prints a heading
     * @param bool $links whether the block prints links
     * @param list<Place> $places where a screen shows the fields; empty for wherever the part stands
     * @return list<FieldDescriptionInterface>
     */
    public function ofBlock(bool $heading, bool $links, array $places = []): array
    {
        $when = $places === [] ? null : $this->fields->condition($places);
        $fields = [];
        if ($heading) {
            $fields[] = $this->fields->record(
                'h',
                (string)__('Heading'),
                $this->groups->heading(),
                [
                    $this->fields->colour('c', (string)__('Colour'), self::IN_RECORD),
                    ...$this->typography(self::IN_RECORD),
                ],
                false,
                $when
            );
        }
        if ($links) {
            $fields[] = $this->fields->record(
                'l',
                (string)__('Links'),
                $this->groups->links(),
                [
                    $this->fields->colour('c', (string)__('Colour'), self::IN_RECORD),
                    $this->fields->colour('ch', (string)__('On hover'), self::IN_RECORD),
                    $this->size(self::IN_RECORD),
                ],
                false,
                $when
            );
        }
        $box = $this->groups->box();

        return [
            ...$fields,
            $this->fields->colour('bg', (string)__('Background'), $box, $when),
            $this->spacing('px', (string)__('Padding, on every side'), $box, $when),
            $this->corners(self::ROUND_BOX, $box, $when),
            $this->fields->flag('line', (string)__('A line above it'), $box, $when),
        ];
    }

    /**
     * The design of a block that takes its colours from what it shows: its corners alone
     *
     * @return list<FieldDescriptionInterface>
     */
    public function ofCornersOnly(): array
    {
        return [$this->corners(self::ROUND_BOX, $this->groups->box())];
    }

    /**
     * A choice per icon set the shop offers
     *
     * @return list<FieldChoiceInterface>
     */
    private function iconSets(): array
    {
        $sets = [];
        foreach ($this->iconSets->sets() as $code => $name) {
            $sets[] = $this->fields->option($code, $name);
        }

        return $sets;
    }

    /**
     * Size, weight and letters
     *
     * @param string $group
     * @param FieldConditionInterface|null $when
     * @return list<FieldDescriptionInterface>
     */
    private function typography(string $group, ?FieldConditionInterface $when = null): array
    {
        return [
            $this->size($group, $when),
            $this->fields->choice('fw', (string)__('Weight'), $group, [
                $this->fields->option('400', (string)__('Regular')),
                $this->fields->option('600', (string)__('Semibold')),
                $this->fields->option('700', (string)__('Bold')),
            ], false, $when),
            $this->fields->choice('tt', (string)__('Letters'), $group, [
                $this->fields->option('caps', (string)__('Capitals')),
                $this->fields->option('typed', (string)__('As typed')),
            ], false, $when),
        ];
    }

    /**
     * A size of text
     *
     * @param string $group
     * @param FieldConditionInterface|null $when
     * @return FieldDescriptionInterface
     */
    private function size(string $group, ?FieldConditionInterface $when = null): FieldDescriptionInterface
    {
        return $this->fields->choice('fs', (string)__('Size'), $group, $this->pixels(self::SIZES), false, $when);
    }

    /**
     * A spacing
     *
     * @param string $name
     * @param string $label
     * @param string $group
     * @param FieldConditionInterface|null $when
     * @return FieldDescriptionInterface
     */
    private function spacing(
        string $name,
        string $label,
        string $group,
        ?FieldConditionInterface $when = null
    ): FieldDescriptionInterface {
        return $this->fields->choice($name, $label, $group, $this->pixels(self::SPACING), false, $when);
    }

    /**
     * Soft or round corners; square is the field left empty
     *
     * @param int $round
     * @param string $group
     * @param FieldConditionInterface|null $when
     * @return FieldDescriptionInterface
     */
    private function corners(
        int $round,
        string $group,
        ?FieldConditionInterface $when = null
    ): FieldDescriptionInterface {
        return $this->fields->choice('r', (string)__('Corners'), $group, [
            $this->fields->option((string)self::SOFT, (string)__('Soft')),
            $this->fields->option((string)$round, (string)__('Round')),
        ], false, $when);
    }

    /**
     * A choice per number of pixels
     *
     * @param list<int> $pixels
     * @return list<FieldChoiceInterface>
     */
    private function pixels(array $pixels): array
    {
        return array_map(
            fn (int $value): FieldChoiceInterface => $this->fields->option(
                (string)$value,
                (string)__('%1 px', $value)
            ),
            $pixels
        );
    }
}
