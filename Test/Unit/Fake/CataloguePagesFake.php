<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Catalogue\CataloguePagesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\CataloguePageInterface;

/**
 * The CMS pages a test lists, the same in every store view
 */
class CataloguePagesFake implements CataloguePagesInterface
{
    /**
     * @param list<CataloguePageInterface> $pages
     */
    public function __construct(private readonly array $pages = [])
    {
    }

    public function every(int $storeId): array
    {
        return $this->pages;
    }
}
