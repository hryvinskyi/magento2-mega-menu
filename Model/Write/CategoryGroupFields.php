<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenu\Model\Editing\CommonFields;
use Hryvinskyi\MegaMenu\Model\Editing\DesignFields;
use Hryvinskyi\MegaMenu\Model\Tree\Check\FieldChecker;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\CategoryOrderInterface;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\CategoryOrders;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldChoiceInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\FieldDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;

/**
 * The fields of a category group, whether it stands among links or in a column as a block
 *
 * `t` a heading; `root` the category whose subcategories it holds (a category, the store view's root, or the tab's
 * category), required; `rest` leaves out the categories an item of the bar links to; `depth` 1 or 2; `sort` an
 * order the pool of orders has; `hideEmpty` leaves out categories with nothing to buy; `viewAll` a link to the
 * category; `show` links or tiles; `count` the number of products beside each; `max` 0 to 50, 0 no limit; `ov`
 * a list of overrides, each naming a category (`cat`) with a title (`t`), a badge or `hide`; `cond` a display rule;
 * `hide` the screens it is not shown on.
 */
class CategoryGroupFields
{
    /**
     * The glyph a screen draws a category group's rows with
     *
     * Both the kind that stands among the items and the kind of block read it, so the two are drawn alike.
     */
    public const ICON = 'sync';

    /**
     * The fields a group takes, in the order they are written
     */
    public const FIELDS = [
        't', 'root', 'rest', 'depth', 'sort', 'hideEmpty', 'viewAll', 'show', 'count', 'max', 'ov', 'cond', 'hide',
    ];

    /**
     * What a new group is set to wherever it stands: a category with nothing to buy is left out
     */
    public const STARTING_CHOICES = ['hideEmpty' => true];

    private const OVERRIDES = 'ov';
    private const OVERRIDE_CATEGORY = 'cat';
    private const OVERRIDE_FIELDS = [self::OVERRIDE_CATEGORY, 't', 'hide', 'badge'];
    private const ROOTS = ['cat', 'root', 'tab'];
    private const CATEGORY = 'cat';
    private const MIN_DEPTH = 1;
    private const SHOW_LINKS = 'links';
    private const SHOW_TILES = 'tiles';
    private const SHOW = [self::SHOW_LINKS, self::SHOW_TILES];
    private const MAX_DEPTH = 2;
    private const NO_LIMIT = 0;
    private const MAX_LIMIT = 50;
    private const BADGE_LENGTH = 40;

    /**
     * @param FieldChecker $fields
     * @param CategoryOrders $orders
     * @param FieldDescriptionFactoryInterface $descriptions
     * @param CommonFields $common
     * @param DesignFields $design
     */
    public function __construct(
        private readonly FieldChecker $fields,
        private readonly CategoryOrders $orders,
        private readonly FieldDescriptionFactoryInterface $descriptions,
        private readonly CommonFields $common,
        private readonly DesignFields $design
    ) {
    }

    /**
     * Describe the fields of a group's own design: an entry's among links, a block's in a column
     *
     * Two fields share the name of each value both take, each shown where the group stands.
     *
     * @return list<FieldDescriptionInterface>
     */
    public function describeDesign(): array
    {
        return [
            ...$this->design->ofEntry([Place::TopLevel, Place::Dropdown]),
            ...$this->design->ofBlock(true, true, [Place::Column]),
        ];
    }

    /**
     * Get what a new group in a column is set to, its heading among it; the category is the caller's to give
     *
     * @return array{t: array<string,string>, hideEmpty: bool}
     */
    public function startingBlock(): array
    {
        return ['t' => ['*' => (string)__('Categories')]] + self::STARTING_CHOICES;
    }

    /**
     * Describe the fields of a category group to a screen that edits one
     *
     * Among links the group gives way to its categories, so only a group in a column has a heading.
     * Nothing stands in for a heading left empty: such a group prints none.
     *
     * @return list<FieldDescriptionInterface> In the order a group is written in
     */
    public function describe(): array
    {
        $categories = (string)__('Categories');
        $overrides = (string)__('In it now');
        $inRecord = '';

        return [
            $this->descriptions->titles(
                't',
                (string)__('Heading'),
                $categories,
                $this->descriptions->condition([Place::Column])
            ),
            $this->descriptions->reference('root', (string)__('Category'), $categories, self::ROOTS, true),
            $this->descriptions->flag(
                'rest',
                (string)__('Leave out the categories the bar links to'),
                $categories
            ),
            $this->descriptions->number(
                'depth',
                (string)__('Levels'),
                $categories,
                self::MIN_DEPTH,
                self::MAX_DEPTH
            ),
            $this->descriptions->choice('sort', (string)__('Order'), $categories, $this->orderChoices()),
            $this->descriptions->flag(
                'hideEmpty',
                (string)__('Leave out categories with nothing to buy'),
                $categories
            ),
            $this->descriptions->flag('viewAll', (string)__('Show a link to the category itself'), $categories),
            $this->descriptions->choice('show', (string)__('Shown as'), $categories, [
                $this->descriptions->option(self::SHOW_LINKS, (string)__('Links')),
                $this->descriptions->option(self::SHOW_TILES, (string)__('Tiles with pictures')),
            ]),
            $this->descriptions->flag('count', (string)__('Show the number of products'), $categories),
            $this->descriptions->number(
                'max',
                (string)__('At most this many'),
                $categories,
                self::NO_LIMIT,
                self::MAX_LIMIT
            ),
            $this->descriptions->records(
                self::OVERRIDES,
                (string)__('Categories given a title of their own'),
                $overrides,
                [
                    $this->descriptions->reference(
                        self::OVERRIDE_CATEGORY,
                        (string)__('Category'),
                        $inRecord,
                        [self::CATEGORY],
                        true
                    ),
                    $this->descriptions->titles('t', (string)__('Title'), $inRecord),
                    $this->descriptions->flag('hide', (string)__('Left out'), $inRecord),
                    $this->descriptions->text('badge', (string)__('Badge'), $inRecord, self::BADGE_LENGTH),
                ],
                self::OVERRIDE_CATEGORY
            ),
            ...$this->common->whenShown(),
        ];
    }

    /**
     * The orders a group may put its categories in, as the orders themselves name them
     *
     * @return list<FieldChoiceInterface>
     */
    private function orderChoices(): array
    {
        return array_map(
            fn (CategoryOrderInterface $order): FieldChoiceInterface => $this->descriptions->option(
                $order->getCode(),
                $order->getLabel()
            ),
            $this->orders->all()
        );
    }

    /**
     * Refuse a group whose fields are not right
     *
     * @param ValuesInterface $values
     * @param string $path the place of the group in the document
     * @return void
     * @throws InvalidTreeException naming the field at fault
     */
    public function check(ValuesInterface $values, string $path): void
    {
        $this->fields->onlyFields($values, self::FIELDS, $path);
        $this->fields->required($values, 'root', $path);
        $this->fields->titles($values, 't', $path);
        $this->fields->reference($values, 'root', self::ROOTS, $path);
        foreach (['rest', 'hideEmpty', 'viewAll', 'count'] as $flag) {
            $this->fields->flag($values, $flag, $path);
        }
        $this->fields->number($values, 'depth', self::MIN_DEPTH, self::MAX_DEPTH, $path);
        $this->fields->oneOf($values, 'sort', $this->orders->codes(), $path);
        $this->fields->oneOf($values, 'show', self::SHOW, $path);
        $this->fields->number($values, 'max', self::NO_LIMIT, self::MAX_LIMIT, $path);
        $this->fields->rule($values, 'cond', $path);
        $this->fields->screens($values, 'hide', $path);
        $this->checkOverrides($values, $path);
    }

    /**
     * Refuse overrides that are not a list of objects, each naming a category, with the fields an override takes
     *
     * @param ValuesInterface $values
     * @param string $path
     * @return void
     * @throws InvalidTreeException
     */
    private function checkOverrides(ValuesInterface $values, string $path): void
    {
        $stored = $values->toArray()[self::OVERRIDES] ?? [];
        $at = $path . '.' . self::OVERRIDES;
        if (!is_array($stored) || !array_is_list($stored)) {
            throw new InvalidTreeException(__('Overrides are a list.'), $at);
        }
        $overrides = $values->children(self::OVERRIDES);
        if (count($overrides) !== count($stored)) {
            throw new InvalidTreeException(__('Each override is an object.'), $at);
        }
        foreach ($overrides as $index => $override) {
            $atOverride = sprintf('%s[%d]', $at, $index);
            $this->fields->onlyFields($override, self::OVERRIDE_FIELDS, $atOverride);
            $this->fields->required($override, self::OVERRIDE_CATEGORY, $atOverride);
            $this->fields->reference($override, self::OVERRIDE_CATEGORY, [self::CATEGORY], $atOverride);
            $this->fields->titles($override, 't', $atOverride);
            $this->fields->flag($override, 'hide', $atOverride);
            $this->fields->text($override, 'badge', self::BADGE_LENGTH, $atOverride);
        }
    }
}
