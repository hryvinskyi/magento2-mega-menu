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
     * The enabled page with an identifier, as one store view shows it
     *
     * A page assigned to the store view itself wins over one assigned to every store view, as on the storefront.
     *
     * @param int $storeId
     * @param string $identifier
     * @return PageFactInterface|null Null when no enabled page has the identifier in the store view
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
