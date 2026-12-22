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
 * A picture of the media folder: its size and its weight
 */
class PictureFile implements PictureFileInterface
{
    /**
     * @param int $width
     * @param int $height
     * @param int $bytes
     */
    public function __construct(
        private readonly int $width,
        private readonly int $height,
        private readonly int $bytes
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getWidth(): int
    {
        return $this->width;
    }

    /**
     * @inheritDoc
     */
    public function getHeight(): int
    {
        return $this->height;
    }

    /**
     * @inheritDoc
     */
    public function getBytes(): int
    {
        return $this->bytes;
    }
}
