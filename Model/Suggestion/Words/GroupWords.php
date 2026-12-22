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
 * The sentences about groups of categories, for a panel and for a whole menu
 *
 * @phpstan-import-type Facts from Candidates
 */
class GroupWords
{
    /**
     * @param Figures $figures
     */
    public function __construct(private readonly Figures $figures)
    {
    }

    /**
     * Name every group with what it holds
     *
     * @param Facts $facts
     * @return string Such as `Work (Satchels, Backpacks) and Travel (Weekenders)`
     */
    public function named(array $facts): string
    {
        return $this->figures->series(array_map(
            static fn (string $title, string $members): string => (string)__('%1 (%2)', $title, $members),
            $facts['lists']['titles'],
            $facts['lists']['members']
        ));
    }

    /**
     * Write the terms visitors searched for, each in quotes
     *
     * @param Facts $facts
     * @return string
     */
    public function terms(array $facts): string
    {
        return $this->figures->series(array_map(
            static fn (string $term): string => (string)__('“%1”', $term),
            $facts['lists']['terms']
        ));
    }
}
