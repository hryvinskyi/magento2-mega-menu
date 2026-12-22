<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion\Search;

use Hryvinskyi\MegaMenu\Model\Suggestion\Search\KeptTerm;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class KeptTermTest extends TestCase
{
    public function testSpellingsThatReadTheSameAreKeptAsOneTerm(): void
    {
        $terms = new KeptTerm();
        self::assertSame('work bag', $terms->of("  Work \t BAG\n"));
        self::assertSame($terms->of("Caf\u{e9}"), $terms->of("CAFE\u{301}"));
    }

    /** @return array<string,array{string,bool}> */
    public static function searches(): array
    {
        return [
            'an e-mail address' => ['anna@example', false],
            'the last number that is kept' => ['size 1234', true],
            'a telephone or an order number' => ['order 12345', false],
            'digits of another script' => ["\u{661}\u{662}\u{663}\u{664}\u{665}", false],
            'one letter' => [' a ', false],
            'two letters' => ['tv', true],
            'as long as a term may be' => [str_repeat('ż', 63), true],
            'one letter too long' => [str_repeat('ż', 64), false],
            'bytes that are no text' => ["bag\xff", false],
            'a character nobody types' => ["bag\u{7}s", false],
        ];
    }

    #[DataProvider('searches')]
    public function testASearchThatMayNameAPersonOrIsNoWordIsNotKept(string $search, bool $kept): void
    {
        self::assertSame($kept, (new KeptTerm())->of($search) !== null);
    }
}
