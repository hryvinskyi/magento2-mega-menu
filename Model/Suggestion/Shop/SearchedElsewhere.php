<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Shop;

use Hryvinskyi\MegaMenu\Model\Suggestion\SignalsInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;

/**
 * A category that visitors of another branch search for gets a link in that branch's panel
 *
 * The branch is the item of the bar whose category holds the pages the searches began on. The category may well be in
 * the menu already, under its own item: that is the way the visitors did not take.
 *
 * @phpstan-import-type Category from SignalsInterface
 * @phpstan-type Branch array{item:PartInterface,category:int,searches:int}
 */
class SearchedElsewhere implements ShopProposalInterface
{
    /** Fewer searches than this in a window are chance. */
    private const LEAST_SEARCHES = 20;

    /** The branch has to be where a good part of the searches began, in percent. */
    private const LEAST_SHARE = 30;

    private const MOST = 5;

    /**
     * @param CategoryTree $tree
     * @param LinkedCategories $linked
     * @param PartTitles $titles
     * @param PartPlaces $places
     */
    public function __construct(
        private readonly CategoryTree $tree,
        private readonly LinkedCategories $linked,
        private readonly PartTitles $titles,
        private readonly PartPlaces $places
    ) {
    }

    /**
     * @inheritDoc
     */
    public function propose(TreeInterface $tree, array $facts, callable $eligible): array
    {
        $categories = $facts['categories'];
        $names = array_column($categories, 'name', 'id');
        $parents = $this->tree->parents($categories);
        usort($categories, static fn (array $a, array $b): int => $b['searches'] <=> $a['searches']);
        $rows = [];
        foreach ($categories as $category) {
            $searches = $category['searches'];
            if ($searches < self::LEAST_SEARCHES || $category['hidden'] || $category['products'] < 1) {
                continue;
            }
            $path = $this->tree->path($parents, $category['id']);
            $branch = $this->branch($tree, $category, $parents);
            $list = $branch === null || $branch['searches'] * 100 < $searches * self::LEAST_SHARE
                || in_array($branch['category'], $path, true)
                || isset($this->linked->of([$branch['item']], $parents, $facts['root'])[$category['id']])
                ? null : $this->places->firstList($branch['item']->getChildren());
            $item = $branch === null ? '' : $this->titles->of($branch['item'], $facts['code'], $names);
            if ($branch === null || $list === null || $item === '') {
                continue;
            }
            $identity = hash('sha256', 'add:' . $category['id'] . ':' . $branch['item']->getId());
            if (!$eligible($identity, $searches, 0)) {
                continue;
            }
            $changes = [['op' => 'add', 'id' => 'suggest_cat_' . $category['id'], 'in' => $list->getId(),
                'to' => count($list->getChildren()),
                'part' => ['k' => 'link', 'link' => ['k' => 'cat', 'id' => $category['id']]]]];
            $rows[] = [
                'item' => [
                    'id' => $identity, 'action' => 'add', 'kind' => 'structure', 'ai' => false,
                    'target' => $list->getId(), 'current' => '', 'proposed' => $category['name'],
                    'location' => $item, 'reason' => '',
                ],
                'reasonKey' => 'panel',
                'facts' => [
                    'texts' => [
                        'term' => $category['term'], 'category' => $category['name'], 'item' => $item,
                        'home' => $names[$category['parent']] ?? '',
                        'path' => $this->tree->named($parents, $category['id'], $names),
                        'heading' => $this->titles->of($list, $facts['code'], $names),
                    ],
                    'numbers' => [
                        'category' => $category['id'],
                        'share' => (int)round($branch['searches'] * 100 / $searches),
                        'distance' => $this->tree->distance($parents, $branch['category'], $category['id']),
                        'column' => $this->places->columnOf($tree, $list->getId()),
                    ],
                    'lists' => [],
                ],
                'changes' => json_encode($changes, JSON_THROW_ON_ERROR), 'value' => $searches, 'total' => 0,
            ];
            if (count($rows) === self::MOST) {
                break;
            }
        }

        return $rows;
    }

    /**
     * Find the item of the bar most of the searches for a category began under
     *
     * @param TreeInterface $tree
     * @param Category $category
     * @param array<int,int> $parents
     * @return Branch|null
     */
    private function branch(TreeInterface $tree, array $category, array $parents): ?array
    {
        $items = [];
        foreach ($tree->getParts() as $part) {
            $fields = $part->getValues();
            $link = $fields->child('link');
            if ($part->getKind() === 'item' && $link->text('k') === 'cat'
                && !$fields->has('cond') && !$fields->has('hide')) {
                $items[$link->number('id')] ??= $part;
            }
        }
        $searches = [];
        foreach ($category['origins'] as $origin => $count) {
            foreach (array_reverse($this->tree->path($parents, $origin)) as $above) {
                if (isset($items[$above])) {
                    $searches[$above] = ($searches[$above] ?? 0) + $count;
                    break;
                }
            }
        }
        if ($searches === []) {
            return null;
        }
        $most = (int)array_search(max($searches), $searches, true);

        return ['item' => $items[$most], 'category' => $most, 'searches' => $searches[$most]];
    }
}
