<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Visit;

/**
 * One type of page a display rule can ask about, and the requests that show such a page
 *
 * A member of the pool of page types; a module adds a type with an item of its own.
 */
interface PageTypeInterface
{
    /**
     * Get the type's code, as a display rule names it
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * Get the type's name as an admin reads it, translated
     *
     * @return string
     */
    public function getLabel(): string;

    /**
     * Whether a request shows a page of this type
     *
     * @param string $fullActionName The request's full action name, such as `catalog_category_view`
     * @return bool
     */
    public function covers(string $fullActionName): bool;
}
