<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion\Search;

use Hryvinskyi\MegaMenu\Model\Suggestion\Search\TermMatches;
use Hryvinskyi\MegaMenu\Model\Suggestion\Search\WordForms;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TermMatchesTest extends TestCase
{
    /** @return array<string,array{string,array<int,string>,?int}> */
    public static function names(): array
    {
        return [
            'one name of several words and one of a single word' => ['strap', [4 => 'Watch Straps', 5 => 'Straps'], 5],
            'a plural that changes the last letter' => ['accessory', [4 => 'Accessories'], 4],
            'a plural term for a singular name' => ['totes', [4 => 'Tote'], 4],
            'capitals and accents' => ['CAFE sets', [4 => 'Café Set'], 4],
            'a letter that is no accented one' => ['zloty', [4 => 'Złoty'], 4],
            'a word that no name has' => ['work bag', [4 => 'Bags'], null],
            'two names that fit equally well' => ['bag', [4 => 'Work Bags', 5 => 'Travel Bags'], null],
            'a part of a word' => ['bag', [4 => 'Bagpipes'], null],
        ];
    }

    /** @param array<int,string> $names */
    #[DataProvider('names')]
    public function testATermNamesTheCategoryWhoseNameHoldsItsWordsAndTheFewestOthers(
        string $term,
        array $names,
        ?int $category
    ): void {
        self::assertSame($category, $this->finder()->of([$term], $names, 'en_US')[$term] ?? null);
    }

    public function testWholeWordsAreComparedInALanguageWithoutListedEndings(): void
    {
        $found = $this->finder()->of(['strap', 'straps'], [5 => 'Straps'], 'tlh');
        self::assertSame(['straps' => 5], $found);
    }

    private function finder(): TermMatches
    {
        return new TermMatches(new WordForms(['en' => ['ies' => 'y', 'es' => '', 's' => '']]));
    }
}
