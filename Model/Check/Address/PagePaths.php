<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

use Hryvinskyi\MegaMenu\Model\Catalogue\CataloguePagesInterface;

/**
 * Paths that are the identifier of a CMS page the store view shows
 */
class PagePaths implements PathLookupInterface
{
    /**
     * @param CataloguePagesInterface $pages
     */
    public function __construct(private readonly CataloguePagesInterface $pages)
    {
    }

    /**
     * @inheritDoc
     */
    public function getVerdict(): PathVerdict
    {
        return PathVerdict::Answers;
    }

    /**
     * @inheritDoc
     */
    public function among(int $storeId, array $paths): array
    {
        $shown = [];
        foreach ($this->pages->every($storeId) as $page) {
            if ($page->isActive()) {
                $shown[] = $page->getIdentifier();
            }
        }

        return array_values(array_intersect($paths, $shown));
    }
}
