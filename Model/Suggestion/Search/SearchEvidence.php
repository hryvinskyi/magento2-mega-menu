<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Search;

/**
 * What the searches of a window say about the categories of a store view
 *
 * A category is judged by the words it was searched for most, in all their spellings together: "strap" and "straps"
 * are one demand. Other words that also name it add nothing, so a count always belongs to the term beside it.
 *
 * @phpstan-import-type Searched from SearchTermsInterface
 * @phpstan-type Demand array{term:string,searches:int,origins:array<int,int>}
 * @phpstan-type Term array{term:string,searches:int,category:int}
 */
class SearchEvidence
{
    /**
     * @param TermMatches $matches
     */
    public function __construct(private readonly TermMatches $matches)
    {
    }

    /**
     * Match the terms and add up what belongs together
     *
     * @param list<Searched> $terms The most searched first
     * @param array<int,string> $names Category ID → its name in the store view
     * @param string $locale
     * @return array{categories:array<int,Demand>,terms:list<Term>} By category ID, and every term with the category
     *         it names, 0 for none
     */
    public function of(array $terms, array $names, string $locale): array
    {
        $named = $this->matches->of(array_column($terms, 'term'), $names, $locale);
        $categories = [];
        $matched = [];
        foreach ($terms as $searched) {
            $category = $named[$searched['term']] ?? 0;
            $matched[] = [
                'term' => $searched['term'], 'searches' => $searched['searches'], 'category' => $category,
            ];
            if ($category === 0) {
                continue;
            }
            $demand = $categories[$category] ?? null;
            if ($demand === null) {
                $categories[$category] = $searched;
            } elseif ($this->matches->same($demand['term'], $searched['term'], $locale)) {
                $categories[$category] = $this->sum($demand, $searched);
            }
        }

        return ['categories' => $categories, 'terms' => $matched];
    }

    /**
     * Add another spelling to a demand
     *
     * @param Demand $demand
     * @param Searched $searched
     * @return Demand
     */
    private function sum(array $demand, array $searched): array
    {
        $demand['searches'] += $searched['searches'];
        foreach ($searched['origins'] as $category => $searches) {
            $demand['origins'][$category] = ($demand['origins'][$category] ?? 0) + $searches;
        }
        ksort($demand['origins']);

        return $demand;
    }
}
