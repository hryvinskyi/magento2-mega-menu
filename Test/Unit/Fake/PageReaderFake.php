<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Catalogue\PageFactInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\PageReaderInterface;

/**
 * CMS pages held in memory: the ones a store view shows, and the identifiers of every page the shop has
 */
class PageReaderFake implements PageReaderInterface
{
    /**
     * @var array<string, PageFactInterface>
     */
    private array $shown = [];

    /**
     * @param list<PageFactInterface> $shown the enabled pages of the store view
     * @param list<string> $elsewhere identifiers of pages the store view does not show
     */
    public function __construct(array $shown = [], private readonly array $elsewhere = [])
    {
        foreach ($shown as $page) {
            $this->shown[$page->getIdentifier()] = $page;
        }
    }

    public function get(int $storeId, string $identifier): ?PageFactInterface
    {
        return $this->shown[$identifier] ?? null;
    }

    public function existsAnywhere(string $identifier): bool
    {
        return isset($this->shown[$identifier]) || in_array($identifier, $this->elsewhere, true);
    }
}
