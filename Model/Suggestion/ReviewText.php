<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Suggestion\Words\SuggestionWordsInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\SuggestionsInterface;

/**
 * Says every kind of suggestion in the language of the person who reads it
 *
 * @phpstan-import-type Pending from Candidates
 * @phpstan-import-type Item from SuggestionsInterface
 */
class ReviewText
{
    /**
     * @param array<string,SuggestionWordsInterface> $words By what a suggestion rests on
     */
    public function __construct(private readonly array $words = [])
    {
    }

    /**
     * Whether a suggestion holds everything its sentences are made from
     *
     * @param Pending $row
     * @return bool
     */
    public function canSay(array $row): bool
    {
        $words = $this->words[$row['reasonKey']] ?? null;

        return $words !== null && array_diff($words->facts(), array_keys(array_merge(...array_values($row['facts']))))
            === [];
    }

    /**
     * Put a suggestion into words
     *
     * @param Pending $row
     * @param string $view The name of the store view it is for
     * @return Item
     */
    public function item(array $row, string $view): array
    {
        $words = $this->words[$row['reasonKey']] ?? throw new \UnexpectedValueException();

        return $words->of($row, $view) + $row['item'];
    }
}
