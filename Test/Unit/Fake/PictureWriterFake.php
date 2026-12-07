<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Picture\PictureWriterInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenPictureInterface;

/**
 * Makes every picture it is asked for, except those of the files a test calls missing, and remembers each request
 *
 * A picture of `<file>` shown at W × H is at `https://shop.test/media/W x H/<file>`, its twice-size file at
 * `https://shop.test/media/2W x 2H/<file>`.
 */
class PictureWriterFake implements PictureWriterInterface
{
    public const MEDIA = 'https://shop.test/media/';

    /**
     * @var list<string> files that cannot be made into a picture
     */
    public array $missing = [];

    /**
     * @var list<array{int, string, int, int, string}> store view, file, width, height, alternative text
     */
    public array $requests = [];

    public function make(
        int $storeId,
        string $mediaFile,
        int $width,
        int $height,
        string $alt
    ): ?WrittenPictureInterface {
        $this->requests[] = [$storeId, $mediaFile, $width, $height, $alt];
        if (in_array($mediaFile, $this->missing, true)) {
            return null;
        }

        return (new WrittenFactoryFake())->picture(
            self::url($mediaFile, $width, $height),
            self::url($mediaFile, 2 * $width, 2 * $height),
            $width,
            $height,
            $alt
        );
    }

    /**
     * The address of a file made at a size
     */
    public static function url(string $mediaFile, int $width, int $height): string
    {
        return self::MEDIA . $width . 'x' . $height . '/' . $mediaFile;
    }
}
