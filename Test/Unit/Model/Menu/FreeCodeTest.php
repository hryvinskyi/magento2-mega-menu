<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Menu;

use Hryvinskyi\MegaMenu\Model\Menu\FreeCode;
use Hryvinskyi\MegaMenu\Model\Menu\MenuCode;
use Hryvinskyi\MegaMenu\Model\Menu\TakenCodesInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The identifier a new menu takes is one no menu has, however long the identifier it starts from
 */
class FreeCodeTest extends TestCase
{
    /**
     * @return array<string, array{string, list<string>, string, string}>
     */
    public static function takenIdentifiers(): array
    {
        $longest = str_repeat('a', MenuCode::MAX_LENGTH);

        return [
            'nothing taken gives the identifier itself' => ['main-menu', [], '', 'main-menu'],
            'the identifier taken gives the second' => ['main-menu', ['main-menu'], '', 'main-menu-2'],
            'the identifier and the second taken gives the third' => [
                'main-menu',
                ['main-menu-2', 'main-menu'],
                '',
                'main-menu-3',
            ],
            'a suffix is put before the number' => ['main-menu', ['main-menu'], 'copy', 'main-menu-copy'],
            'a copy of the longest identifier, its copy taken, is numbered' => [
                $longest,
                [$longest, substr($longest, 0, MenuCode::MAX_LENGTH - 5) . '-copy'],
                'copy',
                substr($longest, 0, MenuCode::MAX_LENGTH - 7) . '-copy-2',
            ],
            'the longest identifier, it and its second taken, gives the third' => [
                $longest,
                [$longest, substr($longest, 0, MenuCode::MAX_LENGTH - 2) . '-2'],
                '',
                substr($longest, 0, MenuCode::MAX_LENGTH - 2) . '-3',
            ],
        ];
    }

    /**
     * @param list<string> $taken
     */
    #[DataProvider('takenIdentifiers')]
    public function testTheNextFreeIdentifier(
        string $identifier,
        array $taken,
        string $suffix,
        string $expected
    ): void {
        $codes = $this->createStub(TakenCodesInterface::class);
        $codes->method('isTaken')->willReturnCallback(
            static fn (string $code): bool => in_array($code, $taken, true)
        );

        self::assertSame($expected, (new FreeCode(new MenuCode(), $codes))->nextFree($identifier, $suffix));
    }
}
