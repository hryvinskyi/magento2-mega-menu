<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * A CMS page of one store view, switched on or not
 */
interface PageFactInterface
{
    /**
     * Get the page's identifier, the part of its address after the store view's base address
     *
     * @return string
     */
    public function getIdentifier(): string;

    /**
     * Get its title
     *
     * @return string
     */
    public function getTitle(): string;

    /**
     * Whether it is switched on, so that the store view serves it
     *
     * @return bool
     */
    public function isActive(): bool;

    /**
     * Get the address the store view serves it at, or would serve it at once it is switched on
     *
     * @return string
     */
    public function getUrl(): string;
}
