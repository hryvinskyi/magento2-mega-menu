<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Picture;

/**
 * What is cut from a source to show it at a size, and the sizes it is made at
 *
 * The cut is the largest box of the shown proportions that fits the source, taken from its middle: a source wider
 * than those proportions loses as much on the left as on the right, a taller one as much at the top as at the
 * bottom. The cut is then made at the shown size, or at its own size when it is smaller than that, so a picture is
 * never made larger than its source; a file of twice the shown size is made only when the cut holds that many pixels.
 */
class PictureFrame
{
    /**
     * The frame of a source shown at a size
     *
     * @param int $sourceWidth
     * @param int $sourceHeight
     * @param int $width the width it is shown at, at least 1
     * @param int $height the height it is shown at, at least 1
     * @return array{top: int, left: int, right: int, bottom: int, width: int, height: int, twice: bool} the pixels
     *         cut away on each side, the size the picture is made at, and whether a file of twice the shown size is
     *         made
     */
    public function of(int $sourceWidth, int $sourceHeight, int $width, int $height): array
    {
        $width = max(1, $width);
        $height = max(1, $height);
        $wider = $sourceWidth * $height > $sourceHeight * $width;
        $cutWidth = $wider ? max(1, intdiv($sourceHeight * $width, $height)) : $sourceWidth;
        $cutHeight = $wider ? $sourceHeight : max(1, intdiv($sourceWidth * $height, $width));
        $left = intdiv($sourceWidth - $cutWidth, 2);
        $top = intdiv($sourceHeight - $cutHeight, 2);
        $fits = $cutWidth >= $width && $cutHeight >= $height;

        return [
            'top' => $top,
            'left' => $left,
            'right' => $sourceWidth - $cutWidth - $left,
            'bottom' => $sourceHeight - $cutHeight - $top,
            'width' => $fits ? $width : $cutWidth,
            'height' => $fits ? $height : $cutHeight,
            'twice' => $cutWidth >= 2 * $width && $cutHeight >= 2 * $height,
        ];
    }
}
