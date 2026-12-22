<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference;

use Hryvinskyi\MegaMenuApi\Api\Data\Reference\CatalogueCategoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\CatalogueInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\CataloguePageInterface;

/**
 * Creates what a catalogue list answers with; each method creates one object from its arguments and computes nothing
 */
interface CatalogueFactoryInterface
{
    /**
     * One category as a store view names it
     *
     * @param int $id
     * @param int $parentId
     * @param int $level 1 at the top of the catalogue
     * @param string $name
     * @param bool $ownName whether the store view sets the name itself
     * @param string $url
     * @param int $productCount
     * @param bool $active
     * @param bool $tabEligible
     * @param bool $included
     * @return CatalogueCategoryInterface
     */
    public function category(
        int $id,
        int $parentId,
        int $level,
        string $name,
        bool $ownName,
        string $url,
        int $productCount,
        bool $active,
        bool $tabEligible,
        bool $included
    ): CatalogueCategoryInterface;

    /**
     * One CMS page as a store view would show it
     *
     * @param string $identifier
     * @param string $title
     * @param string $url
     * @param bool $active
     * @return CataloguePageInterface
     */
    public function page(string $identifier, string $title, string $url, bool $active): CataloguePageInterface;

    /**
     * The categories and the pages of a store view
     *
     * @param list<CatalogueCategoryInterface> $categories
     * @param list<CataloguePageInterface> $pages
     * @return CatalogueInterface
     */
    public function catalogue(array $categories, array $pages): CatalogueInterface;
}
