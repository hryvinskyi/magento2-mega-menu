<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Picture\Adapter;

use Hryvinskyi\MegaMenu\Model\Picture\PictureFileFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Picture\PicturePath;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\PictureFileInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\PictureFilesInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;

/**
 * Reads the pictures of the media folder a menu may show, by the rule every picture a part names keeps
 *
 * A path a part could not name, one that leads out of the media folder once resolved, a file that is not there and
 * a file that is no picture of a kind a menu shows are all read as nothing: a screen that offers the picture cannot
 * show it, as the storefront could not.
 */
class MediaPictureFiles implements PictureFilesInterface
{
    /**
     * The kinds of picture a menu shows
     */
    private const TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP];

    /**
     * @param Filesystem $filesystem
     * @param PicturePath $paths
     * @param MediaFolder $folder
     * @param PictureFileFactoryInterface $files
     */
    public function __construct(
        private readonly Filesystem $filesystem,
        private readonly PicturePath $paths,
        private readonly MediaFolder $folder,
        private readonly PictureFileFactoryInterface $files
    ) {
    }

    /**
     * @inheritDoc
     */
    public function of(string $path): ?PictureFileInterface
    {
        try {
            $this->paths->check($path, '');
        } catch (InvalidTreeException) {
            return null;
        }
        // Only the folder's write handle names the driver that resolves where a path leads; nothing is written here.
        $media = $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        // The media folder reports a file it cannot read with exceptions of every kind; each means no picture here.
        try {
            if (!$this->folder->holds($media, $path) || !$media->isFile($path)) {
                return null;
            }
            $size = getimagesizefromstring($media->readFile($path));
            $bytes = $media->stat($path)['size'] ?? null;
        } catch (\Exception) {
            return null;
        }
        if ($size === false || !in_array($size[2], self::TYPES, true) || !is_int($bytes)) {
            return null;
        }

        return $this->files->create($size[0], $size[1], $bytes);
    }
}
