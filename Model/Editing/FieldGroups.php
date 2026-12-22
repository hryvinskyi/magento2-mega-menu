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

    /**
     * Where a part's own colours stand
     *
     * @return string
     */
    public function colours(): string
    {
        return (string)__('Colours');
    }

    /**
     * Where the size, weight and letters of a part's own text stand
     *
     * @return string
     */
    public function typography(): string
    {
        return (string)__('Typography');
    }

    /**
     * Where a part's own spacing and corners stand
     *
     * @return string
     */
    public function spacingAndShape(): string
    {
        return (string)__('Spacing and shape');
    }

    /**
     * Where what an item shows beside its title stands
     *
     * @return string
     */
    public function iconOrPicture(): string
    {
        return (string)__('Icon or picture');
    }

    /**
     * Where the own design of the panel an item opens stands
     *
     * @return string
     */
    public function itsPanel(): string
    {
        return (string)__('Its panel');
    }

    /**
     * Where the own design of a block's heading stands
     *
     * @return string
     */
    public function heading(): string
    {
        return (string)__('Heading');
    }

    /**
     * Where the own design of a block's links stands
     *
     * @return string
     */
    public function links(): string
    {
        return (string)__('Links');
    }

    /**
     * Where the own design of a block's box stands
     *
     * @return string
     */
    public function box(): string
    {
        return (string)__('Box');
    }
}
