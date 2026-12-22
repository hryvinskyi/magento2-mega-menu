<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Search;

/**
 * The forms a word is recognised by, whatever its case, its accents and its ending for one or for many
 *
 * Two words are the same when they share a form. The endings of a language are data: a language nobody listed has
 * none, and its words are compared whole.
 */
class WordForms
{
    /** What is left of a word without its ending is a word itself only from this length on. */
    private const SHORTEST_STEM = 3;

    /** Capitals and accents off, and the letters a keyboard without them is typed with. */
    private const FOLD = 'NFD; [:Nonspacing Mark:] Remove; NFC; Latin-ASCII; Lower';

    /**
     * @param array<string,array<string,string>> $endings Language → ending → what stands there in the other form
     */
    public function __construct(private readonly array $endings = [])
    {
    }

    /**
     * Get the forms of every word of a text
     *
     * @param string $text
     * @param string $locale Such as `en_US`
     * @return array<string,list<string>> Word, folded → its forms, itself first; a repeated word stands once
     */
    public function of(string $text, string $locale): array
    {
        $folded = (string)transliterator_transliterate(self::FOLD, $text);
        $words = preg_split('/[^\p{L}\p{N}]+/u', $folded, -1, PREG_SPLIT_NO_EMPTY);
        $endings = $this->endings[explode('_', $locale)[0]] ?? [];
        $forms = [];
        foreach ($words === false ? [] : $words as $word) {
            $forms[(string)$word] = [(string)$word];
            foreach ($endings as $ending => $other) {
                $stem = mb_substr($word, 0, -mb_strlen((string)$ending));
                if (str_ends_with($word, (string)$ending) && mb_strlen($stem) >= self::SHORTEST_STEM) {
                    $forms[(string)$word][] = $stem . $other;
                }
            }
        }

        return $forms;
    }
}
