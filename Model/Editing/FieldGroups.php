<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

/**
 * The wording of the sections of a part's form that more than one kind puts its fields in
 *
 * A section only one kind has is named by that kind itself. These are the ones two kinds would otherwise each spell
 * for themselves, which is how two forms of the same shape come to read differently.
 */
class FieldGroups
{
    /**
     * Where a part's title and what it leads to stand
     *
     * @return string
     */
    public function titleAndLink(): string
    {
        return (string)__('Title and link');
    }

    /**
     * Where what makes a part catch the eye stands
     *
     * @return string
     */
    public function emphasis(): string
    {
        return (string)__('Emphasis');
    }

    /**
     * Where what decides whether a part is shown stands
     *
     * @return string
     */
    public function display(): string
    {
        return (string)__('Display');
    }
}
