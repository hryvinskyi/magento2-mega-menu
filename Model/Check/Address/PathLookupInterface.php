<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

/**
 * One place that knows paths of the shop: its address book, its pages, its routes, its files
 *
 * A module whose own router answers paths adds a lookup to the `lookups` argument of `ShopPaths`, and names its
 * router in the `known` argument of `OtherRouters`.
 */
interface PathLookupInterface
{
    /**
     * Get what this lookup tells about each path it knows
     *
     * @return PathVerdict
     */
    public function getVerdict(): PathVerdict;

    /**
     * Get the paths this lookup knows in a store view
     *
     * @param int $storeId
     * @param list<string> $paths Without a query, a fragment and the slashes around them; never empty ones
     * @return list<string> Those of the paths given that it knows
     */
    public function among(int $storeId, array $paths): array;
}
