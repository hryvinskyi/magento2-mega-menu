<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * A category as one store view shows it
 */
interface CategoryFactInterface
{
    /**
     * Get the category's ID
     *
     * @return int
     */
    public function getId(): int;

    /**
     * Get the ID of the category it stands under
     *
     * @return int
     */
    public function getParentId(): int;

    /**
     * Get its name in the store view
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Get the address the store view serves its page at
     *
     * @return string
     */
    public function getUrl(): string;

    /**
     * Whether it is enabled in the store view
     *
     * @return bool
     */
    public function isActive(): bool;

    /**
     * Whether its own "Include in Menu" is set in the store view
     *
     * @return bool
     */
    public function isInMenu(): bool;

    /**
     * Get its picture
     *
     * @return string The picture's path in the media folder; '' when it has none
     */
    public function getImage(): string;
}
