<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Picture\Adapter;

use Hryvinskyi\MegaMenu\Model\Picture\PictureFileFactory;
use Hryvinskyi\MegaMenu\Model\Picture\PictureFileFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\PictureFileInterface;

/**
 * Delegates to the generated factory of what a screen is told about a picture
 */
class PictureFileFactoryAdapter implements PictureFileFactoryInterface
{
    /**
     * @param PictureFileFactory $files
     */
    public function __construct(private readonly PictureFileFactory $files)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(int $width, int $height, int $bytes): PictureFileInterface
    {
        return $this->files->create(['width' => $width, 'height' => $height, 'bytes' => $bytes]);
    }
}
