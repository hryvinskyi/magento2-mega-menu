<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Adapter;

use Magento\Catalog\Model\Category\FileInfo;

/**
 * Turns a category's stored picture into its path in the media folder
 *
 * The shop stores a picture either as a file name in the folder of category pictures or as a path from the root of
 * the shop into the media folder; it reads both the way the category's own picture address does. A path outside
 * the media folder is no picture the menu can show.
 */
class CategoryImage
{
    /**
     * @param FileInfo $files
     */
    public function __construct(private readonly FileInfo $files)
    {
    }

    /**
     * The picture's path in the media folder
     *
     * @param string $stored the value of the category's picture attribute
     * @return string '' when there is no picture the menu can show
     */
    public function pathOf(string $stored): string
    {
        if ($stored === '') {
            return '';
        }
        if ($this->files->isBeginsWithMediaDirectoryPath($stored)) {
            return ltrim($this->files->getRelativePathToMediaDirectory($stored), '/');
        }

        return str_starts_with($stored, '/') ? '' : ltrim(FileInfo::ENTITY_MEDIA_PATH, '/') . '/' . $stored;
    }
}
