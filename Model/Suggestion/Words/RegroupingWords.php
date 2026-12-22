<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Words;

use Hryvinskyi\MegaMenu\Model\Suggestion\Candidates;

/**
 * A list of categories that would become several, each under a heading
 *
 * @phpstan-import-type Facts from Candidates
 */
class RegroupingWords implements SuggestionWordsInterface
{
    /**
     * @param Figures $figures
     * @param GroupWords $groups
     */
    public function __construct(private readonly Figures $figures, private readonly GroupWords $groups)
    {
    }

    /**
     * @inheritDoc
     */
    public function facts(): array
    {
        return ['item', 'way', 'searches', 'categories', 'column', 'alone', 'terms', 'titles', 'members'];
    }

    /**
     * @inheritDoc
     */
    public function of(array $row, string $view): array
    {
        $facts = $row['facts'];
        $next = $this->figures->place($facts['numbers']['categories'] + 1);

        return [
            'title' => (string)__('Group the %1 panel %2', $facts['texts']['item'], $facts['texts']['way']),
            'reason' => $this->reason($facts),
            'steps' => [
                ['icon' => 'edit', 'text' => $this->change($facts)],
                ['icon' => 'info', 'text' => $next === null
                    ? (string)__('These are links of your own, so a new category would not appear by itself any more.')
                    : (string)__(
                        'These are links of your own, so a %1 category would not appear by itself any more.',
                        $next
                    )],
            ],
            'note' => (string)__('Arrives as a version of its own, so you can compare the two before deciding.'),
            'done' => '',
        ];
    }

    /**
     * Say what the groups would answer
     *
     * @param Facts $facts
     * @return string
     */
    private function reason(array $facts): string
    {
        $headings = $this->figures->firstWord(count($facts['lists']['titles']));
        $categories = $this->figures->word($facts['numbers']['categories']);
        if ($facts['lists']['terms'] === []) {
            return (string)__('%1 headings over the same %2 categories, in place of one list.', $headings, $categories);
        }

        return (string)__(
            'Visitors search for %1 %2 times in 30 days, and no category is called that. %3 headings over the same %4'
            . ' categories would answer those words.',
            $this->groups->terms($facts),
            $this->figures->count($facts['numbers']['searches']),
            $headings,
            $categories
        );
    }

    /**
     * Say what becomes of the list
     *
     * @param Facts $facts
     * @return string
     */
    private function change(array $facts): string
    {
        $item = $facts['texts']['item'];
        $lists = $this->figures->word(count($facts['lists']['titles']));
        $groups = $this->groups->named($facts);
        $whole = $facts['numbers']['alone'] === 1;
        $place = $this->figures->place($facts['numbers']['column']);
        if ($place === null) {
            $column = $this->figures->count($facts['numbers']['column']);

            return $whole
                ? (string)__('Column %1 of %2 becomes %3 short lists: %4.', $column, $item, $lists, $groups)
                : (string)__(
                    'The category list in column %1 of %2 becomes %3 short lists: %4.',
                    $column,
                    $item,
                    $lists,
                    $groups
                );
        }

        return $whole
            ? (string)__('The %1 column of %2 becomes %3 short lists: %4.', $place, $item, $lists, $groups)
            : (string)__(
                'The category list in the %1 column of %2 becomes %3 short lists: %4.',
                $place,
                $item,
                $lists,
                $groups
            );
    }
}
