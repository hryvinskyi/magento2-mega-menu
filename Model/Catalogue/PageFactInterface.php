<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * An enabled CMS page as one store view shows it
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
     * Get the address the store view serves it at
     *
     * @return string
     */
    public function getUrl(): string;
}
