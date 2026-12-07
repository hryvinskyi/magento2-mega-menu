<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\FieldDescriptionFactoryInterface;

/**
 * The two fields every kind of part shares, described once: when a part is shown, and the screens it is not shown on
 *
 * The engine reads `cond` of any part as its display rule and `hide` as the screens it is left off, so the wording
 * of both belongs to the menu rather than to one kind.
 */
class CommonFields
{
    private const RULE = 'cond';
    private const SCREENS = 'hide';

    /**
     * @param FieldDescriptionFactoryInterface $fields
     */
    public function __construct(private readonly FieldDescriptionFactoryInterface $fields)
    {
    }

    /**
     * The display rule of a part
     *
     * @return FieldDescriptionInterface
     */
    public function rule(): FieldDescriptionInterface
    {
        return $this->fields->rule(self::RULE, (string)__('Shown when'));
    }

    /**
     * The screens a part is not shown on
     *
     * @return FieldDescriptionInterface
     */
    public function hiddenScreens(): FieldDescriptionInterface
    {
        return $this->fields->screens(self::SCREENS, (string)__('Hidden on'));
    }
}
