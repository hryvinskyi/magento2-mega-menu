<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Reference\Catalogue;
use Hryvinskyi\MegaMenu\Model\Reference\CatalogueCategory;
use Hryvinskyi\MegaMenu\Model\Reference\CatalogueFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Reference\CataloguePage;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\CatalogueCategoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\CatalogueInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\CataloguePageInterface;

/**
 * Creates what a catalogue list answers with, as the generated factories would
 */
class CatalogueFactoryFake implements CatalogueFactoryInterface
{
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
    ): CatalogueCategoryInterface {
        return new CatalogueCategory(
            $id,
            $parentId,
            $level,
            $name,
            $ownName,
            $url,
            $productCount,
            $active,
            $tabEligible,
            $included
        );
    }

    public function page(string $identifier, string $title, string $url, bool $active): CataloguePageInterface
    {
        return new CataloguePage($identifier, $title, $url, $active);
    }

    public function catalogue(array $categories, array $pages): CatalogueInterface
    {
        return new Catalogue($categories, $pages);
    }
}
