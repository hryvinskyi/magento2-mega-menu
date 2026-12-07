<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Catalogue;

use Hryvinskyi\MegaMenu\Model\Catalogue\SwatchValue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A swatch reaches the menu only as a hex colour or as a picture's path in the media folder; anything else is none
 */
class SwatchValueTest extends TestCase
{
    private const TEXT = 0;
    private const COLOUR = 1;
    private const PICTURE = 2;
    private const EMPTY = 3;

    /**
     * @return array<string, array{int, string, string}>
     */
    public static function swatches(): array
    {
        return [
            'a colour of three hex digits' => [self::COLOUR, '#f0a', '#f0a'],
            'a colour of six hex digits' => [self::COLOUR, '#FF00aa', '#FF00aa'],
            'a colour of eight hex digits' => [self::COLOUR, '#ff00aa80', '#ff00aa80'],
            'a colour of four hex digits' => [self::COLOUR, '#ff0a', ''],
            'a colour that is not a hex colour' => [self::COLOUR, 'red;background:url(x)', ''],
            'a picture' => [self::PICTURE, '/a/b/silk.png', 'attribute/swatch/a/b/silk.png'],
            'a picture with no file' => [self::PICTURE, '', ''],
            'a text swatch' => [self::TEXT, 'Red', ''],
            'an empty swatch' => [self::EMPTY, '#ff0000', ''],
        ];
    }

    #[DataProvider('swatches')]
    public function testTheSwatchHandedOn(int $type, string $stored, string $handedOn): void
    {
        self::assertSame($handedOn, (new SwatchValue())->of($type, $stored));
    }
}
