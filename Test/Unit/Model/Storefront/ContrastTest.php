<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Storefront;

use Hryvinskyi\MegaMenu\Model\Storefront\Contrast;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The contrast of two colours as the web's accessibility guidelines measure it, and the text colour that reads
 * better on a background
 */
class ContrastTest extends TestCase
{
    /**
     * @return array<string, array{string, string, float}>
     */
    public static function pairs(): array
    {
        return [
            'a dark red on a warm white' => ['#a13a1c', '#f3eee6', 5.80],
            'a light terracotta on the same white' => ['#d98a5a', '#f3eee6', 2.35],
            'the same pair the other way round' => ['#f3eee6', '#a13a1c', 5.80],
            'black on white, the most there is' => ['#000000', '#ffffff', 21.0],
            'a colour on itself, the least there is' => ['#808080', '#808080', 1.0],
        ];
    }

    #[DataProvider('pairs')]
    public function testTheRatioOfTwoColoursIsTheirRelativeLuminancesCompared(
        string $one,
        string $other,
        float $ratio
    ): void {
        self::assertEqualsWithDelta($ratio, (new Contrast())->ratio($one, $other), 0.01);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function backgrounds(): array
    {
        return [
            'a dark green' => ['#1f3a2e', '#ffffff'],
            'a warm white' => ['#f3eee6', '#333333'],
            'a middle grey, where white reads a little better' => ['#808080', '#ffffff'],
        ];
    }

    #[DataProvider('backgrounds')]
    public function testTheBetterOfTwoTextColoursIsTheOneThatContrastsMoreWithTheBackground(
        string $background,
        string $best
    ): void {
        self::assertSame($best, (new Contrast())->best($background, '#333333', '#ffffff'));
    }

    public function testAColourThatIsNotSixHexadecimalDigitsIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Contrast())->ratio('red', '#ffffff');
    }
}
