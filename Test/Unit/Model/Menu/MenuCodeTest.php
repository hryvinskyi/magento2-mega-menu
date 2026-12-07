<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Menu;

use Hryvinskyi\MegaMenu\Model\Menu\MenuCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A menu's identifier is worked out from its name, and stays within its column when a tail is put after it
 */
class MenuCodeTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function names(): array
    {
        return [
            'letters are lower-cased and a space becomes a dash' => ['Main menu', 'main-menu'],
            'an ampersand and the spaces around it become one dash' => ['Trade & B2B', 'trade-b2b'],
            'a name of nothing but other characters is "menu"' => ['!!!', 'menu'],
            'an accented letter is another character' => ['Café Crème', 'caf-cr-me'],
            'dashes at the ends are dropped' => ['  Sale  ', 'sale'],
            'a name longer than the column is cut without a trailing dash' => [
                str_repeat('a', 63) . ' ' . str_repeat('b', 10),
                str_repeat('a', 63),
            ],
        ];
    }

    #[DataProvider('names')]
    public function testTheIdentifierOfAName(string $name, string $identifier): void
    {
        self::assertSame($identifier, (new MenuCode())->fromName($name));
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function tails(): array
    {
        $longest = str_repeat('a', MenuCode::MAX_LENGTH);

        return [
            'no tail leaves the identifier as it is' => ['main-menu', '', 'main-menu'],
            'a tail is put after the identifier' => ['main-menu', '-copy', 'main-menu-copy'],
            'an identifier that fills the column is shortened to make room for the tail' => [
                $longest,
                '-copy',
                substr($longest, 0, MenuCode::MAX_LENGTH - 5) . '-copy',
            ],
            'the shortened identifier keeps no dash at its end' => [
                str_repeat('a', MenuCode::MAX_LENGTH - 6) . '-bags',
                '-copy',
                str_repeat('a', MenuCode::MAX_LENGTH - 6) . '-copy',
            ],
        ];
    }

    #[DataProvider('tails')]
    public function testAnIdentifierWithATailFitsTheColumn(string $identifier, string $tail, string $expected): void
    {
        self::assertSame($expected, (new MenuCode())->withTail($identifier, $tail));
    }
}
