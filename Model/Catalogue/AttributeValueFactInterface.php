<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * One value of a filterable attribute that products listed in a category have
 */
interface AttributeValueFactInterface
{
    /**
     * Get the option's ID
     *
     * @return int
     */
    public function getOptionId(): int;

    /**
     * Get the option's label in the store view
     *
     * @return string
     */
    public function getLabel(): string;

    /**
     * Get how many listed products have the value
     *
     * @return int
     */
    public function getCount(): int;

    /**
     * Get the option's swatch
     *
     * @return string A hex colour (`#` and 3, 6 or 8 hex digits), a picture's path in the media folder, or '' none
     */
    public function getSwatch(): string;
}
