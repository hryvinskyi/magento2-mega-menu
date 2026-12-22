<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Words;

/** A title that a store view shows in another language, or not at all */
class TranslationWords implements SuggestionWordsInterface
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
        return ['place', 'item', 'language', 'draft', 'shown'];
    }

    /**
     * @inheritDoc
     */
    public function of(array $row, string $view): array
    {
        ['texts' => $texts, 'numbers' => $numbers] = $row['facts'];
        $language = $this->figures->language($texts['language']);
        $today = $numbers['shown'] === 1
            ? (string)__('It shows in %1 there today.', $language)
            : (string)__('It has no title there today.');

        return [
            'title' => (string)__('“%1” in %2', $row['item']['current'], $view),
            'reason' => trim($this->place($texts['place'], $texts['item'], $numbers['draft'] === 1) . ' ' . $today),
            'steps' => [],
            'note' => '',
            'labels' => ['current' => $language, 'proposed' => $view],
            'done' => '',
        ];
    }

    /**
     * Say where the title stands
     *
     * @param string $place
     * @param string $item The item of the bar whose submenu holds it
     * @param bool $draft Whether the menu visitors see does not have it yet
     * @return string '' when the item has no title to name it by
     */
    private function place(string $place, string $item, bool $draft): string
    {
        if ($place !== 'bar' && $item === '') {
            return '';
        }

        return (string)match ([$place, $draft]) {
            ['bar', false] => __('Item of the bar.'),
            ['bar', true] => __('Item of the bar, in the draft.'),
            ['link', false] => __('Link in %1.', $item),
            ['link', true] => __('Link in %1, in the draft.', $item),
            default => $draft ? __('Heading in %1, in the draft.', $item) : __('Heading in %1.', $item),
        };
    }
}
