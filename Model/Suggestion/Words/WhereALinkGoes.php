<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Words;

/** The sentence that says where a new link would stand */
class WhereALinkGoes
{
    /**
     * @param Figures $figures
     */
    public function __construct(private readonly Figures $figures)
    {
    }

    /**
     * Say what is added, and to which list
     *
     * @param array<string,string> $texts The `category` and its `path` from the top, the `item` of the bar whose
     *        submenu holds the list or '' when the category becomes one itself, and the list's `heading` or ''
     * @param int $column The column of the panel, 0 where there are none
     * @return string
     */
    public function sentence(array $texts, int $column): string
    {
        ['path' => $path, 'item' => $item, 'heading' => $heading] = $texts;
        if ($item === '') {
            return (string)__('%1 becomes the last item of the bar.', $texts['category']);
        }
        if ($column === 0) {
            return $heading === ''
                ? (string)__('A link to %1 is added to %2.', $path, $item)
                : (string)__('A link to %1 is added under “%2” in %3.', $path, $heading, $item);
        }
        $place = $this->figures->place($column);
        if ($place === null) {
            $number = $this->figures->count($column);

            return $heading === ''
                ? (string)__('A link to %1 is added to the list in column %2 of %3.', $path, $number, $item)
                : (string)__('A link to %1 is added under “%2”, in column %3 of %4.', $path, $heading, $number, $item);
        }

        return $heading === ''
            ? (string)__('A link to %1 is added to the list in the %2 column of %3.', $path, $place, $item)
            : (string)__('A link to %1 is added under “%2”, in the %3 column of %4.', $path, $heading, $place, $item);
    }
}
