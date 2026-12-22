<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

/**
 * Judges the paths of the shop a menu links to by lookups, never by a request, so it is quick enough for a page
 */
interface ShopPathsInterface
{
    /**
     * Get what is known of each path in one store view
     *
     * @param int $storeId
     * @param list<string> $paths As typed: starting with "/", with a query or a fragment or without
     * @return array<string, PathVerdict> By the path as typed
     */
    public function verdicts(int $storeId, array $paths): array;

    /**
     * Get the address a visitor of a store view opens for a path
     *
     * @param int $storeId
     * @param string $path As typed
     * @return string
     */
    public function addressOf(int $storeId, string $path): string;
}
