<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Words;

/** A category that visitors of another panel search for */
class PanelLinkWords implements SuggestionWordsInterface
{
    /**
     * @param Figures $figures
     * @param WhereALinkGoes $where
     */
    public function __construct(private readonly Figures $figures, private readonly WhereALinkGoes $where)
    {
    }

    /**
     * @inheritDoc
     */
    public function facts(): array
    {
        return ['term', 'category', 'item', 'home', 'path', 'heading', 'share', 'distance', 'column'];
    }

    /**
     * @inheritDoc
     */
    public function of(array $row, string $view): array
    {
        ['texts' => $texts, 'numbers' => $numbers] = $row['facts'];
        ['category' => $category, 'item' => $item, 'home' => $home] = $texts;
        $searched = (string)__(
            '%1 searches for “%2” in the last 30 days, and %3 of them began on a page under %4.',
            $this->figures->count($row['value']),
            $texts['term'],
            $this->figures->share($numbers['share'], 100),
            $item
        );

        return [
            'title' => (string)__('Add “%1” to the %2 panel', $category, $item),
            'reason' => $searched . ' ' . $this->away($category, $home, $item, $numbers['distance']),
            'steps' => [['icon' => 'add', 'text' => $this->where->sentence($texts, $numbers['column'])]],
            'note' => $home === ''
                ? (string)__('It stays where it is in the catalogue as well.')
                : (string)__('It stays under %1 as well.', $home),
            'done' => (string)__('“%1” was added to the %2 panel in the draft.', $category, $item),
        ];
    }

    /**
     * Say where the category sits and how far that is from the panel
     *
     * @param string $category
     * @param string $home '' for a top category
     * @param string $item
     * @param int $clicks
     * @return string
     */
    private function away(string $category, string $home, string $item, int $clicks): string
    {
        $many = $this->figures->word($clicks);
        if ($home === '') {
            return $clicks === 1
                ? (string)__('%1 is a top category, one click away from %2.', $category, $item)
                : (string)__('%1 is a top category, %2 clicks away from %3.', $category, $many, $item);
        }

        return $clicks === 1
            ? (string)__('%1 sits under %2, one click away from %3.', $category, $home, $item)
            : (string)__('%1 sits under %2, %3 clicks away from %4.', $category, $home, $many, $item);
    }
}
