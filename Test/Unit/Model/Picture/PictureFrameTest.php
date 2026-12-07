<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Picture;

use Hryvinskyi\MegaMenu\Model\Picture\PictureFrame;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What is cut from a source to show it at a size, and at which sizes it is made
 */
class PictureFrameTest extends TestCase
{
    /**
     * @return array<string, array{int, int, int, int, array<string, int|bool>}>
     */
    public static function frames(): array
    {
        return [
            'a source wider than the shown proportions loses as much on the left as on the right' => [
                1500, 1500, 300, 375,
                ['top' => 0, 'left' => 150, 'right' => 150, 'bottom' => 0, 'width' => 300, 'height' => 375,
                    'twice' => true],
            ],
            'a source taller than the shown proportions loses as much at the top as at the bottom' => [
                1200, 2000, 300, 375,
                ['top' => 250, 'left' => 0, 'right' => 0, 'bottom' => 250, 'width' => 300, 'height' => 375,
                    'twice' => true],
            ],
            'a source of exactly twice the shown size is made at both sizes' => [
                600, 750, 300, 375,
                ['top' => 0, 'left' => 0, 'right' => 0, 'bottom' => 0, 'width' => 300, 'height' => 375,
                    'twice' => true],
            ],
            'a source one pixel short of twice the shown size is made at the shown size only' => [
                599, 750, 300, 375,
                ['top' => 1, 'left' => 0, 'right' => 0, 'bottom' => 1, 'width' => 300, 'height' => 375,
                    'twice' => false],
            ],
            'a source smaller than the shown size is made at its own size, never larger' => [
                200, 250, 300, 375,
                ['top' => 0, 'left' => 0, 'right' => 0, 'bottom' => 0, 'width' => 200, 'height' => 250,
                    'twice' => false],
            ],
        ];
    }

    /**
     * @param array<string, int|bool> $frame
     */
    #[DataProvider('frames')]
    public function testThePictureIsCutFromTheMiddleOfTheSourceAndNeverMadeLargerThanIt(
        int $sourceWidth,
        int $sourceHeight,
        int $width,
        int $height,
        array $frame
    ): void {
        self::assertSame($frame, (new PictureFrame())->of($sourceWidth, $sourceHeight, $width, $height));
    }
}
