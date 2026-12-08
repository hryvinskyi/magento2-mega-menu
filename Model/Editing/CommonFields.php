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
 * of both belongs to the menu rather than to one kind. The two stand together in a section of their own, which is
 * why a kind asks for both at once; a kind that shows the screens beside its own fields asks for that one field
 * alone and names the section it stands in.
 */
class CommonFields
{
    private const RULE = 'cond';
    private const SCREENS = 'hide';

    /**
     * @param FieldDescriptionFactoryInterface $fields
     * @param FieldGroups $groups
     */
    public function __construct(
        private readonly FieldDescriptionFactoryInterface $fields,
        private readonly FieldGroups $groups
    ) {
    }

    /**
     * The fields that say when a part is shown: its display rule, and the screens it is left off
     *
     * @return list<FieldDescriptionInterface>
     */
    public function whenShown(): array
    {
        return [
            $this->fields->rule(self::RULE, (string)__('Shown when'), $this->groups->display()),
            $this->hiddenScreens($this->groups->display()),
        ];
    }

    /**
     * The screens a part is not shown on, standing in the section named
     *
     * @param string $group
     * @return FieldDescriptionInterface
     */
    public function hiddenScreens(string $group): FieldDescriptionInterface
    {
        return $this->fields->screens(self::SCREENS, (string)__('Hidden on'), $group);
    }
}
