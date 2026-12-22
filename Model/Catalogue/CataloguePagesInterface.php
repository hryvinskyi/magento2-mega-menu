<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

use Hryvinskyi\MegaMenuApi\Api\Data\Reference\CataloguePageInterface;

/**
 * Every CMS page one store view could show, switched on or off, for a person to choose from
 */
interface CataloguePagesInterface
{
    /**
     * Every page assigned to a store view or to every store view, one for each identifier
     *
     * Of two pages with one identifier, the one the storefront would show wins: a switched-on page over a switched-off
     * one, then a page assigned to the store view itself over one assigned to every store view.
     *
     * @param int $storeId
     * @return list<CataloguePageInterface> By identifier
     */
    public function every(int $storeId): array;
}
