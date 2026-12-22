<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Menu\Seed\CatalogueSeed;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\PartPlaces;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\PartTitles;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderInterface;

/**
 * A starter replaces only a catalogue seed. A regrouping replaces one automatic block in place.
 *
 * @phpstan-import-type Context from ProviderInterface as Input
 * @phpstan-import-type Proposal from ProviderInterface
 * @phpstan-import-type Facts from Candidates
 */
class Structure implements ProposalBuilderInterface
{
    /** One group is the list it was made from. */
    private const LEAST_GROUPS = 2;

    /** More terms than this make no sentence. */
    private const MOST_TERMS = 3;

    /**
     * @param PartPlaces $places
     * @param PartTitles $titles
     */
    public function __construct(private readonly PartPlaces $places, private readonly PartTitles $titles)
    {
    }

    /**
     * A starter may replace only a single unchanged catalogue group.
     *
     * @param TreeInterface $tree
     * @return bool
     */
    public function isSeed(TreeInterface $tree): bool
    {
        $parts = $tree->getParts();
        if (count($parts) !== 1 || $parts[0]->getId() !== CatalogueSeed::GROUP_ID || $parts[0]->getKind() !== 'cats') {
            return false;
        }
        $fields = $parts[0]->getValues();
        return $fields->child('root')->text('k') === 'root'
            && array_diff($fields->keys(), ['root', 'rest', 'depth', 'sort', 'hideEmpty']) === []
            && $fields->flag('rest') && $fields->number('depth', 1) === 2
            && $fields->text('sort', 'pos') === 'pos' && $fields->flag('hideEmpty');
    }

    /**
     * @inheritDoc
     */
    public function build(
        array $context,
        array $proposal,
        TreeInterface $tree,
        TreeInterface $live,
        array $facts
    ): ?array {
        $starter = $proposal['action'] === 'starter';
        $key = $proposal['target'];
        $part = $starter ? ($tree->getParts()[0] ?? null) : $tree->find($key);
        if ($part === null || $part->getKind() !== 'cats'
            || count($proposal['groups']) < self::LEAST_GROUPS) {
            return null;
        }
        $ids = array_merge(...array_column($proposal['groups'], 'categories'));
        if (count($ids) !== count(array_unique($ids)) || array_diff($ids, array_column($context['categories'], 'id'))) {
            return null;
        }
        $parent = $tree->parentOf($part->getId());
        $names = array_column($facts['categories'], 'name', 'id');
        $item = $this->places->itemOf($tree, $part->getId());
        $panel = $starter || $item === null ? '' : $this->titles->of($item, $facts['code'], $names);
        if ($starter) {
            if ($key !== '' || !$this->isSeed($tree)) {
                return null;
            }
        } else {
            $expected = array_column($context['panels'], 'categories', 'key')[$key] ?? [];
            sort($expected);
            sort($ids);
            if (!$context['wording'] || $parent?->getKind() !== 'col' || $ids !== $expected || $panel === '') {
                return null;
            }
        }
        $position = array_search($part, $parent?->getChildren() ?? $tree->getParts(), true);
        if ($position === false) {
            return null;
        }
        $changes = [['op' => 'remove', 'id' => $part->getId()]];
        foreach ($proposal['groups'] as $index => $group) {
            $id = 'sg_' . substr(hash('sha256', $part->getId() . ':' . $index), 0, 16);
            $kids = [];
            foreach ($group['categories'] as $category) {
                $kids[] = ['id' => $id . '_' . $category, 'k' => $starter ? 'item' : 'link',
                    'link' => ['k' => 'cat', 'id' => $category]];
            }
            $fields = $starter ? ['k' => 'item', 'link' => ['k' => 'none'], 'sub' => 'drop'] : ['k' => 'links'];
            $changes[] = ['op' => 'add', 'id' => $id, 'in' => $parent?->getId() ?? '', 'to' => $position + $index,
                'part' => $fields + ['t' => ['*' => $group['title']], 'kids' => $kids]];
        }
        return [
            'item' => [
                'id' => hash('sha256', $proposal['action'] . ':' . $key), 'action' => $starter ? 'starter' : 'regroup',
                'kind' => 'structure', 'target' => $part->getId(), 'ai' => true, 'current' => '',
                'location' => $panel, 'reason' => '',
                'proposed' => $starter ? $proposal['text'] : (string)__('%1 %2', $panel, $proposal['text']),
            ],
            'reasonKey' => $starter ? 'starter' : 'regroup',
            'facts' => $starter
                ? $this->facts($context, $proposal, false)
                : $this->regrouping($context, $proposal, $tree, $part, $panel),
            'changes' => json_encode($changes, JSON_THROW_ON_ERROR), 'value' => 0, 'total' => 0,
        ];
    }

    /**
     * Say what a regrouping rests on and where it stands
     *
     * @param Input $context
     * @param Proposal $proposal
     * @param TreeInterface $tree
     * @param PartInterface $part
     * @param string $panel The title of the item of the bar
     * @return Facts
     */
    private function regrouping(
        array $context,
        array $proposal,
        TreeInterface $tree,
        PartInterface $part,
        string $panel
    ): array {
        $facts = $this->facts($context, $proposal, true);

        return [
            'texts' => ['item' => $panel, 'way' => $proposal['text']],
            'numbers' => $facts['numbers'] + [
                'column' => $this->places->columnOf($tree, $part->getId()),
                'alone' => count($tree->parentOf($part->getId())?->getChildren() ?? []) === 1 ? 1 : 0,
            ],
            'lists' => $facts['lists'],
        ];
    }

    /**
     * Name the groups with their categories, and add up the searches they answer
     *
     * @param Input $context
     * @param Proposal $proposal
     * @param bool $nameless Whether only the terms no category answers count
     * @return Facts
     */
    private function facts(array $context, array $proposal, bool $nameless): array
    {
        $names = array_column($context['categories'], 'name', 'id');
        $terms = array_slice(array_filter(
            $context['terms'] ?? [],
            static fn (array $term): bool => in_array($term['id'], $proposal['terms'] ?? [], true)
                && !($nameless && $term['named'])
        ), 0, self::MOST_TERMS);

        return [
            'texts' => [],
            'numbers' => [
                'searches' => array_sum(array_column($terms, 'searches')),
                'categories' => count(array_merge(...array_column($proposal['groups'], 'categories'))),
            ],
            'lists' => [
                'terms' => array_column($terms, 'text'),
                'titles' => array_column($proposal['groups'], 'title'),
                'members' => array_map(
                    static fn (array $group): string => implode(', ', array_map(
                        static fn (int $id): string => $names[$id] ?? '',
                        $group['categories']
                    )),
                    $proposal['groups']
                ),
            ],
        ];
    }
}
