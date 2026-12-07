<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenu\Model\Tree\Check\FieldChecker;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\CategoryOrders;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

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
     * The fields a group takes, in the order they are written
     */
    public const FIELDS = [
        't', 'root', 'rest', 'depth', 'sort', 'hideEmpty', 'viewAll', 'show', 'count', 'max', 'ov', 'cond', 'hide',
    ];

    private const OVERRIDES = 'ov';
    private const OVERRIDE_FIELDS = ['cat', 't', 'hide', 'badge'];
    private const ROOTS = ['cat', 'root', 'tab'];
    private const SHOW = ['links', 'tiles'];
    private const MAX_DEPTH = 2;
    private const MAX_LIMIT = 50;
    private const BADGE_LENGTH = 40;

    /**
     * @param FieldChecker $fields
     * @param CategoryOrders $orders
     */
    public function __construct(
        private readonly FieldChecker $fields,
        private readonly CategoryOrders $orders
    ) {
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
        $this->fields->number($values, 'depth', 1, self::MAX_DEPTH, $path);
        $this->fields->oneOf($values, 'sort', $this->orders->codes(), $path);
        $this->fields->oneOf($values, 'show', self::SHOW, $path);
        $this->fields->number($values, 'max', 0, self::MAX_LIMIT, $path);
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
            $this->fields->required($override, 'cat', $atOverride);
            $this->fields->reference($override, 'cat', ['cat'], $atOverride);
            $this->fields->titles($override, 't', $atOverride);
            $this->fields->flag($override, 'hide', $atOverride);
            $this->fields->text($override, 'badge', self::BADGE_LENGTH, $atOverride);
        }
    }
}
