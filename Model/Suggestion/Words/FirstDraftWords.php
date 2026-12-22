<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Words;

/** The first draft of a menu that so far lists the whole catalogue by itself */
class FirstDraftWords implements SuggestionWordsInterface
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
        return ['searches', 'categories', 'terms', 'titles', 'members'];
    }

    /**
     * @inheritDoc
     */
    public function of(array $row, string $view): array
    {
        $facts = $row['facts'];
        $items = count($facts['lists']['titles']);
        $holds = (string)__(
            '%1 items hold %2 of your categories.',
            $this->figures->firstWord($items),
            $this->figures->word($facts['numbers']['categories'])
        );

        return [
            'title' => (string)__('A first draft of the menu'),
            'reason' => $facts['lists']['terms'] === [] ? $holds : (string)__(
                'Visitors search for %1 %2 times in 30 days.',
                $this->groups->terms($facts),
                $this->figures->count($facts['numbers']['searches'])
            ) . ' ' . $holds,
            'steps' => [
                ['icon' => 'edit', 'text' => (string)__(
                    'The list of all categories becomes %1 items: %2.',
                    $this->figures->word($items),
                    $this->groups->named($facts)
                )],
                ['icon' => 'info', 'text' => (string)__(
                    'These are links of your own, so a new category would not appear by itself.'
                )],
            ],
            'note' => '',
            'done' => (string)__('The draft of the menu now has the proposed items.'),
        ];
    }
}
