<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Words;

/** An item of the bar that is hardly used */
class QuietItemWords implements SuggestionWordsInterface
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
        return ['item', 'into'];
    }

    /**
     * @inheritDoc
     */
    public function of(array $row, string $view): array
    {
        ['item' => $item, 'into' => $into] = $row['facts']['texts'];

        return [
            'title' => (string)__('Move “%1” out of the bar', $item),
            'reason' => (string)__(
                '%1 of %2 clicks in 30 days: %3.',
                $this->figures->count($row['value']),
                $this->figures->count($row['total']),
                $this->figures->share($row['value'], $row['total'])
            ),
            'steps' => [
                ['icon' => 'remove', 'text' => (string)__('%1 leaves the bar.', $item)],
                ['icon' => 'add', 'text' => (string)__('It becomes the last link under %1.', $into)],
            ],
            'note' => '',
            'done' => (string)__('“%1” was moved under %2 in the draft.', $item, $into),
        ];
    }
}
