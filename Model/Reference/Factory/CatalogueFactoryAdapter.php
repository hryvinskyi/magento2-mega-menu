<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference\Factory;

use Hryvinskyi\MegaMenu\Model\Reference\CatalogueCategoryFactory;
use Hryvinskyi\MegaMenu\Model\Reference\CatalogueFactory;
use Hryvinskyi\MegaMenu\Model\Reference\CatalogueFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Reference\CataloguePageFactory;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\CatalogueCategoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\CatalogueInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\CataloguePageInterface;

/**
 * Delegates to the generated factories of what a catalogue list answers with
 */
class CatalogueFactoryAdapter implements CatalogueFactoryInterface
{
    /**
     * @param CatalogueCategoryFactory $categories
     * @param CataloguePageFactory $pages
     * @param CatalogueFactory $catalogues
     */
    public function __construct(
        private readonly CatalogueCategoryFactory $categories,
        private readonly CataloguePageFactory $pages,
        private readonly CatalogueFactory $catalogues
    ) {
    }

    /**
     * @inheritDoc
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
    ): CatalogueCategoryInterface {
        return $this->categories->create([
            'id' => $id,
            'parentId' => $parentId,
            'level' => $level,
            'name' => $name,
            'ownName' => $ownName,
            'url' => $url,
            'productCount' => $productCount,
            'active' => $active,
            'tabEligible' => $tabEligible,
            'included' => $included,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function page(string $identifier, string $title, string $url, bool $active): CataloguePageInterface
    {
        return $this->pages->create([
            'identifier' => $identifier,
            'title' => $title,
            'url' => $url,
            'active' => $active,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function catalogue(array $categories, array $pages): CatalogueInterface
    {
        return $this->catalogues->create(['categories' => $categories, 'pages' => $pages]);
    }
}
