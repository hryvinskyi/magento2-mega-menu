<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Picture;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenPictureInterface;

/**
 * Makes the files a written menu shows a picture with, when the menu is written and never when a page is requested
 */
interface PictureWriterInterface
{
    /**
     * Make a picture of the shown size cut from the middle of the source, and one of twice that size if it fits
     *
     * The twice-size file is made only when the source is large enough for it. Never larger than the source: a
     * source smaller than the shown size gives a picture of the source's own size, with that width and height. A
     * file already made from the same source is not made again.
     *
     * @param int $storeId the store view whose addresses the picture carries
     * @param string $mediaFile the source's path in the media folder
     * @param int $width the width it is shown at, in pixels
     * @param int $height the height it is shown at, in pixels
     * @param string $alt the alternative text
     * @return WrittenPictureInterface|null Null when the source is missing, is not a picture, or lies outside the
     *         media folder
     */
    public function make(
        int $storeId,
        string $mediaFile,
        int $width,
        int $height,
        string $alt
    ): ?WrittenPictureInterface;
}
