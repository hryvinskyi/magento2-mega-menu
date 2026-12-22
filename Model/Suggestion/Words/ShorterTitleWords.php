<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Words;

/** A title that could be shorter */
class ShorterTitleWords implements SuggestionWordsInterface
{
    /**
     * @param Figures $figures
     */
    public function __construct(private readonly Figures $figures)
    {
    }

    /**
     * @inheritDoc
     */
    public function facts(): array
    {
        return ['place', 'item', 'letters', 'longest', 'linked'];
    }

    /**
     * @inheritDoc
     */
    public function of(array $row, string $view): array
    {
        ['texts' => $texts, 'numbers' => $numbers] = $row['facts'];
        $letters = $this->figures->firstWord($numbers['letters']);
        $linked = $numbers['linked'] === 1;
        $inBar = $texts['place'] === 'bar' || $texts['item'] === '';

        return [
            'title' => (string)__('A shorter title for “%1”', $row['item']['current']),
            'reason' => (string)match (true) {
                $inBar && $numbers['longest'] === 1 =>
                    __('%1 letters, the longest title in the %2 bar.', $letters, $view),
                $inBar => __('%1 letters, in the %2 bar.', $letters, $view),
                default => __('%1 letters, in the %2 panel.', $letters, $texts['item']),
            },
            'steps' => [],
            'note' => $linked
                ? (string)__('Changes the title in the menu only. The category keeps its name.')
                : (string)__('Changes the title in the menu only.'),
            'labels' => [
                'current' => $linked ? (string)__('In the catalogue') : (string)__('Today'),
                'proposed' => (string)__('In this menu'),
            ],
            'done' => (string)__('The %1 title was changed in the draft.', $view),
            'letters' => $letters,
            'longest' => $inBar && $numbers['longest'] === 1,
        ];
    }
}
