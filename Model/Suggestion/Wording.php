<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\PartPlaces;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\PartTitles;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;

/**
 * A shorter title, or one in the language of the store view
 *
 * @phpstan-import-type Evidence from SignalsInterface
 */
class Wording implements ProposalBuilderInterface
{
    private const LINKS = ['item', 'link'];

    /**
     * @param PartPlaces $places
     * @param PartTitles $titles
     */
    public function __construct(private readonly PartPlaces $places, private readonly PartTitles $titles)
    {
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
        $action = $proposal['action'];
        $target = $proposal['target'];
        $translation = $action === 'translation';
        $title = array_column($context['titles'], null, 'key')[$target] ?? null;
        $part = $tree->find($target);
        if (!in_array($action, ['translation', 'title'], true) || !$context[$translation ? 'translate' : 'wording']
            || $title === null || $part === null || $title['translate'] !== $translation || $proposal['groups'] !== []
            || (!$translation && mb_strlen($proposal['text']) >= mb_strlen($title['text']))) {
            return null;
        }
        $place = $this->place($tree, $part, $facts);

        return [
            'item' => [
                'id' => hash('sha256', $action . ':' . $target), 'action' => $action, 'kind' => $action,
                'target' => $target, 'current' => $title['text'], 'proposed' => $proposal['text'], 'ai' => true,
                'location' => $place['item'], 'reason' => '',
            ],
            'reasonKey' => $action, 'locale' => $context['locale'], 'code' => $facts['code'],
            'facts' => [
                'texts' => $place + ($translation ? ['language' => $title['language'] ?? $facts['defaultLocale']] : []),
                'numbers' => $translation
                    ? ['draft' => $live->find($target) === null ? 1 : 0, 'shown' => ($title['shown'] ?? true) ? 1 : 0]
                    : $this->length($tree, $part, $title['text'], $facts),
                'lists' => [],
            ],
            'changes' => '', 'value' => 0, 'total' => 0,
        ];
    }

    /**
     * Say where in the menu a title stands
     *
     * @param TreeInterface $tree
     * @param PartInterface $part
     * @param Evidence $facts
     * @return array{place:string,item:string} `item` is the title of the item of the bar above it, '' for one itself
     */
    private function place(TreeInterface $tree, PartInterface $part, array $facts): array
    {
        $top = $this->places->itemOf($tree, $part->getId());
        if ($top === null || $top->getId() === $part->getId()) {
            return ['place' => 'bar', 'item' => ''];
        }

        return [
            'place' => in_array($part->getKind(), self::LINKS, true) ? 'link' : 'heading',
            'item' => $this->titles->of($top, $facts['code'], array_column($facts['categories'], 'name', 'id')),
        ];
    }

    /**
     * Measure a title in letters, and against the other titles of the bar
     *
     * @param TreeInterface $tree
     * @param PartInterface $part
     * @param string $title
     * @param Evidence $facts
     * @return array{letters:int,longest:int,linked:int}
     */
    private function length(TreeInterface $tree, PartInterface $part, string $title, array $facts): array
    {
        $names = array_column($facts['categories'], 'name', 'id');
        $longest = $tree->parentOf($part->getId()) === null;
        foreach ($longest ? $tree->getParts() : [] as $item) {
            $other = $item->getId() === $part->getId() ? '' : $this->titles->of($item, $facts['code'], $names);
            $longest = $longest && mb_strlen($other) < mb_strlen($title);
        }
        $typed = $part->getValues()->texts('t');

        return [
            'letters' => (int)preg_match_all('/[\p{L}\p{N}]/u', $title),
            'longest' => $longest ? 1 : 0,
            'linked' => trim($typed[$facts['code']] ?? '') . trim($typed['*'] ?? '') === '' ? 1 : 0,
        ];
    }
}
