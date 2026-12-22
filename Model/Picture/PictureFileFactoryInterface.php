<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Picture;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\PictureFileInterface;

/**
 * Creates what a screen is told about a picture of the media folder
 */
interface PictureFileFactoryInterface
{
    /**
     * A picture of a size and a weight
     *
     * @param int $width in pixels
     * @param int $height in pixels
     * @param int $bytes
     * @return PictureFileInterface
     */
    public function create(int $width, int $height, int $bytes): PictureFileInterface;
}
