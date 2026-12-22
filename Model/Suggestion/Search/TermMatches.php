<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Search;

/**
 * Which category a search term asks for
 *
 * Every word of the term stands in the category's name. The name with the fewest other words wins, and two that fit
 * equally well say nothing: a guess between them would send the shop's owner the wrong way.
 */
class TermMatches
{
    /**
     * @param WordForms $forms
     */
    public function __construct(private readonly WordForms $forms)
    {
    }

    /**
     * Get the category each term names
     *
     * @param list<string> $terms
     * @param array<int,string> $names Category ID → its name in the store view
     * @param string $locale The language of the store view
     * @return array<array-key,int> Term → category ID; a term no name answers is left out
     */
    public function of(array $terms, array $names, string $locale): array
    {
        $words = [];
        foreach ($names as $id => $name) {
            $words[$id] = $this->forms->of($name, $locale);
        }
        $matches = [];
        foreach ($terms as $term) {
            $category = $this->best($this->forms->of($term, $locale), $words);
            if ($category !== null) {
                $matches[$term] = $category;
            }
        }

        return $matches;
    }

    /**
     * Whether two terms are the same words, in one spelling or in two
     *
     * @param string $one
     * @param string $other
     * @param string $locale
     * @return bool
     */
    public function same(string $one, string $other, string $locale): bool
    {
        $words = $this->forms->of($one, $locale);
        $others = $this->forms->of($other, $locale);

        return count($words) === count($others) && $this->others($words, $others) === 0;
    }

    /**
     * Find the one name that holds every word and the fewest others
     *
     * @param array<string,list<string>> $wanted
     * @param array<int,array<string,list<string>>> $names
     * @return int|null
     */
    private function best(array $wanted, array $names): ?int
    {
        $best = null;
        $fewest = PHP_INT_MAX;
        foreach ($wanted === [] ? [] : $names as $id => $words) {
            $others = $this->others($wanted, $words);
            if ($others === null || $others > $fewest) {
                continue;
            }
            $best = $others === $fewest ? null : $id;
            $fewest = $others;
        }

        return $best;
    }

    /**
     * Count the words of a name that nobody asked for
     *
     * @param array<string,list<string>> $wanted
     * @param array<string,list<string>> $words
     * @return int|null Null when the name lacks a word that was asked for
     */
    private function others(array $wanted, array $words): ?int
    {
        foreach ($wanted as $forms) {
            $held = false;
            foreach ($words as $word => $own) {
                if (array_intersect($forms, $own) !== []) {
                    unset($words[$word]);
                    $held = true;
                    break;
                }
            }
            if (!$held) {
                return null;
            }
        }

        return count($words);
    }
}
