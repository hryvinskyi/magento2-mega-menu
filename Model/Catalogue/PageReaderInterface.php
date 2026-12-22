<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * What the engine needs to know about the shop's CMS pages
 *
 * A page is identified across shops by its identifier, never by its row ID.
 */
interface PageReaderInterface
{
    /**
     * The page with an identifier among those of a store view, switched on or not
     *
     * One that is switched on wins, then one assigned to the store view itself over one assigned to every store view,
     * so a page the storefront shows is the page it shows.
     *
     * @param int $storeId
     * @param string $identifier
     * @return PageFactInterface|null Null when no page of the store view has the identifier
     */
    public function get(int $storeId, string $identifier): ?PageFactInterface;

    /**
     * Whether any page of the shop has the identifier, enabled or not, in any store view
     *
     * @param string $identifier
     * @return bool
     */
    public function existsAnywhere(string $identifier): bool;
}
