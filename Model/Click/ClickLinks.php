<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

use Hryvinskyi\MegaMenu\Model\Catalogue\ProductGlimpsesInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickLinksInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;

/**
 * Enumerates destinations in render order. Only product cards need names from outside the document.
 *
 * @phpstan-import-type Destination from ClickLinksInterface
 * @phpstan-type Candidate array{link:string,title:string,where:string,product?:int,requires?:list<int>}
 */
class ClickLinks implements ClickLinksInterface
{
    /**
     * @param ProductGlimpsesInterface $products
     */
    public function __construct(private readonly ProductGlimpsesInterface $products)
    {
    }

    /**
     * @inheritDoc
     */
    public function of(WrittenMenuInterface $menu): array
    {
        return $this->destinations($menu);
    }

    /**
     * Check a navigation against just the named branch.
     *
     * @param WrittenMenuInterface $menu
     * @param string $top
     * @param string $link
     * @return bool
     */
    public function contains(WrittenMenuInterface $menu, string $top, string $link): bool
    {
        return $this->destinations($menu, [$top, $link]) !== [];
    }

    /**
     * Resolve card names together for the selected bar entries.
     *
     * @param WrittenMenuInterface $menu
     * @param array{string,string}|null $only Exact bar and destination keys for a receipt
     * @return list<Destination>
     */
    private function destinations(WrittenMenuInterface $menu, ?array $only = null): array
    {
        $pending = [];
        $ids = [];
        foreach ($menu->getEntries() as $bar) {
            if ($only !== null && $bar->getKey() !== $only[0]) {
                continue;
            }
            foreach ($this->entry($bar) as $candidate) {
                if ($only !== null && $candidate['link'] !== $only[1]) {
                    continue;
                }
                if (isset($candidate['product'])) {
                    $ids[$candidate['product']] = $candidate['product'];
                }
                foreach ($candidate['requires'] ?? [] as $id) {
                    $ids[$id] = $id;
                }
                $pending[] = [$bar, $candidate];
                if ($only !== null) {
                    break 2;
                }
            }
        }
        $products = $ids === [] ? [] : $this->products->of($menu->getHead()->getStoreId(), array_values($ids));
        $links = [];
        foreach ($pending as [$bar, $candidate]) {
            $title = $candidate['title'];
            if (isset($candidate['product'])) {
                $product = $products[$candidate['product']] ?? null;
                if ($product === null) {
                    continue;
                }
                $title = $product->getName();
            }
            if (isset($candidate['requires']) && !array_intersect($candidate['requires'], array_keys($products))) {
                continue;
            }
            $links[] = [
                'top' => $bar->getKey(),
                'link' => $candidate['link'],
                'title' => $title,
                'barTitle' => $bar->getTitle(),
                'where' => $candidate['where'],
            ];
        }

        return $links;
    }

    /**
     * Visit a bar or dropdown entry and descend into its submenu.
     *
     * @param WrittenEntryInterface $entry
     * @param string|null $where Parent path below the bar, null at the bar itself
     * @return iterable<Candidate>
     */
    private function entry(WrittenEntryInterface $entry, ?string $where = null): iterable
    {
        $submenu = $entry->getSubmenu();
        if ($entry->getLink() !== null) {
            yield ['link' => $entry->getKey(), 'title' => $entry->getTitle(), 'where' => $where ?? ''];
        }
        if ($submenu === null) {
            return;
        }
        $path = $where === null ? '' : $this->path($where, $entry->getTitle());
        foreach ($submenu->getEntries() as $child) {
            yield from $this->entry($child, $path);
        }
        yield from $this->columns($submenu->getColumns(), $path);
        foreach ($submenu->getTabs() as $tab) {
            if ($tab->getLink() !== null) {
                yield ['link' => $tab->getKey(), 'title' => $tab->getTitle(), 'where' => $path];
            }
            yield from $this->columns($tab->getColumns(), $this->path($path, $tab->getTitle()));
        }
    }

    /**
     * Join the nonempty labels along the path to a destination.
     *
     * @param string $parent
     * @param string $title
     * @return string
     */
    private function path(string $parent, string $title): string
    {
        return $parent === '' || $title === '' ? $parent . $title : $parent . ' / ' . $title;
    }

    /**
     * Visit the anchors of each block in a panel.
     *
     * @param list<WrittenColumnInterface> $columns
     * @param string $tab
     * @return iterable<Candidate>
     */
    private function columns(array $columns, string $tab): iterable
    {
        foreach ($columns as $column) {
            foreach ($column->getBlocks() as $block) {
                $title = $block->getTitle();
                if ($block->getLink() !== null) {
                    yield ['link' => $block->getKey(), 'title' => $title, 'where' => $tab];
                }
                $where = $this->path($tab, $title);
                foreach ($block->getEntries() as $entry) {
                    if ($entry->getLink() !== null) {
                        yield ['link' => $entry->getKey(), 'title' => $entry->getTitle(), 'where' => $where];
                    }
                }
                $ids = $block->getValues()['ids'] ?? [];
                $cards = [];
                if ($block->getKind() === 'products' && is_array($ids)) {
                    foreach ($ids as $id) {
                        if (is_int($id) && $id > 0) {
                            $cards[$id] = $id;
                        }
                    }
                }
                foreach ($cards as $id) {
                    yield [
                        'link' => $block->getKey() . ':p' . $id,
                        'title' => '',
                        'where' => $where,
                        'product' => $id,
                    ];
                }
                $all = $block->getAll();
                if ($all !== null && $all->getLink() !== null) {
                    $more = ['link' => $all->getKey(), 'title' => $all->getTitle(), 'where' => $where];
                    if ($block->getKind() === 'products') {
                        $more['requires'] = array_values($cards);
                    }
                    yield $more;
                }
            }
        }
    }
}
