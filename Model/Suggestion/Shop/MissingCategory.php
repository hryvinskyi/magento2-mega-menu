<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Shop;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;

/** A category with goods in it that nothing in the menu leads to: first the searched for, then the largest */
class MissingCategory implements ShopProposalInterface
{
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
        $known = $this->linked->of($tree->getParts(), $parents, $facts['root']);
        $list = $this->places->firstList($tree->getParts());
        $item = $list === null ? null : $this->places->itemOf($tree, $list->getId());
        $place = [
            'item' => $item === null ? '' : $this->titles->of($item, $facts['code'], $names),
            'heading' => $list === null ? '' : $this->titles->of($list, $facts['code'], $names),
        ];
        $column = $list === null ? 0 : $this->places->columnOf($tree, $list->getId());
        usort($categories, static fn (array $a, array $b): int =>
            [$b['searches'], $b['products']] <=> [$a['searches'], $a['products']]);
        $rows = [];
        foreach ($categories as $category) {
            $id = $category['id'];
            if (isset($known[$id]) || $category['hidden'] || $category['products'] < 1
                || trim($category['name']) === '') {
                continue;
            }
            $searched = $category['searches'] > 0;
            $value = $searched ? $category['searches'] : $category['products'];
            $identity = hash('sha256', 'add:' . $id);
            if (!$eligible($identity, $value, 0)) {
                continue;
            }
            $changes = [['op' => 'add', 'id' => 'suggest_cat_' . $id, 'in' => $list?->getId() ?? '',
                'to' => count($list?->getChildren() ?? $tree->getParts()),
                'part' => ['k' => $list === null ? 'item' : 'link', 'link' => ['k' => 'cat', 'id' => $id]]]];
            $rows[] = [
                'item' => [
                    'id' => $identity, 'action' => 'add', 'kind' => 'structure', 'ai' => false,
                    'target' => $list?->getId() ?? '', 'current' => '', 'proposed' => $category['name'],
                    'location' => $place['item'], 'reason' => '',
                ],
                'reasonKey' => $searched ? 'searches' : 'products',
                'facts' => [
                    'texts' => $place + [
                        'term' => $category['term'], 'category' => $category['name'],
                        'path' => $this->tree->named($parents, $id, $names),
                    ],
                    'numbers' => ['category' => $id, 'column' => $column],
                    'lists' => [],
                ],
                'changes' => json_encode($changes, JSON_THROW_ON_ERROR), 'value' => $value, 'total' => 0,
            ];
            if (count($rows) === self::MOST) {
                break;
            }
        }

        return $rows;
    }
}
