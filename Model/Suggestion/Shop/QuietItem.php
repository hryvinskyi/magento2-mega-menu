<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Shop;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;

/**
 * The item of the bar that is hardly used moves into the first dropdown
 *
 * Only a plain link can move: an item with a submenu would take the submenu along. An item that came to the bar after
 * the first day counted stays: it had fewer days to be clicked than the others.
 */
class QuietItem implements ShopProposalInterface
{
    /** Fewer clicks than this in the whole menu say nothing about one item. */
    private const LEAST_CLICKS = 100;

    /** The share of the clicks an item keeps its place with, in percent. */
    private const QUIET_SHARE = 1;

    /**
     * @param PartTitles $titles
     */
    public function __construct(private readonly PartTitles $titles)
    {
    }

    /**
     * @inheritDoc
     */
    public function propose(TreeInterface $tree, array $facts, callable $eligible): array
    {
        $total = array_sum($facts['hits']);
        $names = array_column($facts['categories'], 'name', 'id');
        $items = array_filter($tree->getParts(), static fn (PartInterface $part): bool => $part->getKind() === 'item'
            && !$part->getValues()->has('cond') && !$part->getValues()->has('hide'));
        $into = null;
        foreach ($items as $item) {
            if ($item->getValues()->text('sub') === 'drop') {
                $into = $item;
                break;
            }
        }
        $under = $into === null ? '' : $this->titles->of($into, $facts['code'], $names);
        if ($into === null || $under === '' || $total < self::LEAST_CLICKS) {
            return [];
        }
        $quiet = null;
        foreach ($items as $item) {
            $key = $item->getId();
            $clicks = $facts['hits'][$key] ?? null;
            $title = $this->titles->of($item, $facts['code'], $names);
            if ($clicks === null || $title === '' || !isset($facts['lasting'][$key])
                || $clicks * 100 > $total * self::QUIET_SHARE
                || $clicks >= ($quiet['clicks'] ?? $total)
                || $item->getValues()->text('sub', 'none') !== 'none'
                || $item->getValues()->child('link')->text('k') === 'none') {
                continue;
            }
            $identity = hash('sha256', 'move:' . $key . ':' . $into->getId());
            if ($eligible($identity, $clicks, $total)) {
                $quiet = ['id' => $identity, 'key' => $key, 'title' => $title, 'clicks' => $clicks];
            }
        }
        if ($quiet === null) {
            return [];
        }
        $changes = [['op' => 'move', 'id' => $quiet['key'], 'in' => $into->getId(),
            'to' => count($into->getChildren())]];

        return [[
            'item' => [
                'id' => $quiet['id'], 'action' => 'move', 'kind' => 'structure', 'ai' => false,
                'target' => $quiet['key'], 'current' => $quiet['title'], 'proposed' => $under,
                'location' => '', 'reason' => '',
            ],
            'reasonKey' => 'clicks',
            'facts' => ['texts' => ['item' => $quiet['title'], 'into' => $under], 'numbers' => [], 'lists' => []],
            'changes' => json_encode($changes, JSON_THROW_ON_ERROR), 'value' => $quiet['clicks'], 'total' => $total,
        ]];
    }
}
