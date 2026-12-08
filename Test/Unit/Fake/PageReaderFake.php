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
use Hryvinskyi\MegaMenu\Model\Catalogue\SearchedPagesInterface;

/**
 * CMS pages held in memory: the ones a store view shows, and the identifiers of every page the shop has
 *
 * A search matches a shown page whose title holds the words, whatever their case, and answers them by identifier.
 */
class PageReaderFake implements PageReaderInterface, SearchedPagesInterface
{
    /**
     * Every search the pages were asked, as `<words>/<storeId>/<limit>`
     *
     * @var list<string>
     */
    public array $searchesAsked = [];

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

    public function named(int $storeId, string $words, int $limit): array
    {
        $this->searchesAsked[] = $words . '/' . $storeId . '/' . $limit;
        $found = [];
        foreach ($this->shown as $page) {
            if (stripos($page->getTitle(), $words) !== false) {
                $found[] = $page;
            }
        }
        usort(
            $found,
            static fn (PageFactInterface $one, PageFactInterface $other): int
                => $one->getIdentifier() <=> $other->getIdentifier()
        );

        return array_slice($found, 0, max(0, $limit));
    }
}
