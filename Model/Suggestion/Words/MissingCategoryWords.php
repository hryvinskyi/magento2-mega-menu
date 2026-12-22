<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Words;

/**
 * A category that nothing in the menu leads to, by its searches or by what it lists
 *
 * The reason names it with the categories above it, because a shop may have the same name in two branches.
 */
class MissingCategoryWords implements SuggestionWordsInterface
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
        return ['term', 'category', 'item', 'path', 'heading', 'column'];
    }

    /**
     * @inheritDoc
     */
    public function of(array $row, string $view): array
    {
        ['texts' => $texts, 'numbers' => $numbers] = $row['facts'];
        $category = $texts['category'];

        return [
            'title' => (string)__('Add “%1” to the menu', $category),
            'reason' => $texts['term'] === ''
                ? $this->listed($texts['path'], $row['value'])
                : (string)__(
                    '%1 searches for “%2” in the last 30 days, and nothing in the menu leads to %3.',
                    $this->figures->count($row['value']),
                    $texts['term'],
                    $texts['path']
                ),
            'steps' => [['icon' => 'add', 'text' => $this->where->sentence($texts, $numbers['column'])]],
            'note' => '',
            'done' => (string)__('“%1” was added to the draft.', $category),
        ];
    }

    /**
     * Say what a category nobody searched for has to offer
     *
     * @param string $path The category after the ones above it
     * @param int $products
     * @return string
     */
    private function listed(string $path, int $products): string
    {
        return $products === 1
            ? (string)__('%1 lists 1 product, and nothing in the menu leads to it.', $path)
            : (string)__(
                '%1 lists %2 products, and nothing in the menu leads to it.',
                $path,
                $this->figures->count($products)
            );
    }
}
