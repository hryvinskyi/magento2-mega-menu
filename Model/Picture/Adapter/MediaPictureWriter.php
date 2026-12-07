<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Picture\Adapter;

use Hryvinskyi\MegaMenu\Model\Catalogue\StoreAddressInterface;
use Hryvinskyi\MegaMenu\Model\Log\MenuLogInterface;
use Hryvinskyi\MegaMenu\Model\Picture\PictureFrame;
use Hryvinskyi\MegaMenu\Model\Picture\PictureWriterInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenPictureInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\PictureFactoryInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\Framework\Image\AdapterFactory;
use Psr\Log\LoggerInterface;

/**
 * Makes pictures with the platform's image adapter, from sources in the media folder into the media folder
 *
 * A picture is kept at `mega_menu/cache/<width>x<height>/<hash>.<extension>`, the size being the one it is shown at
 * (twice that for the larger file) and the hash taken from the source's path, its size in bytes and the time it was
 * last changed: a replaced source gives a new name, and a file whose name exists already is not made again.
 *
 * A source path is untrusted: one that is absolute, names a parent folder, holds a backslash or a control character,
 * or leads outside the media folder once resolved (through a link, say) is no picture, and nothing outside the
 * media folder is read or written.
 *
 * Every case without a picture answers null, and leaves a trace of its own kind. A source that is refused, is not
 * there or is not a picture is a fact about the shop's data — a category whose picture file is gone, say — and is
 * noted in the module's own log, which writes only while the shop asks for it. A failure of the media folder or of
 * the image adapter while a picture is made (a folder it cannot write, a kind of picture the adapter cannot open) is
 * something the person who runs the shop must be able to find, and goes to the platform's log as a warning.
 */
class MediaPictureWriter implements PictureWriterInterface
{
    private const FOLDER = 'mega_menu/cache/';

    /**
     * The kinds of picture a source may be
     */
    private const TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP];

    /**
     * @param Filesystem $filesystem
     * @param AdapterFactory $images
     * @param PictureFrame $frames
     * @param StoreAddressInterface $addresses
     * @param PictureFactoryInterface $written
     * @param LoggerInterface $logger
     * @param MenuLogInterface $log
     */
    public function __construct(
        private readonly Filesystem $filesystem,
        private readonly AdapterFactory $images,
        private readonly PictureFrame $frames,
        private readonly StoreAddressInterface $addresses,
        private readonly PictureFactoryInterface $written,
        private readonly LoggerInterface $logger,
        private readonly MenuLogInterface $log
    ) {
    }

    /**
     * @inheritDoc
     */
    public function make(
        int $storeId,
        string $mediaFile,
        int $width,
        int $height,
        string $alt
    ): ?WrittenPictureInterface {
        $media = $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        if ($width < 1 || $height < 1 || !$this->staysInside($media, $mediaFile)) {
            $this->noPicture('A menu picture was not made: its source is refused or is not there.', $mediaFile);

            return null;
        }
        // The media folder and the platform's image adapter report what they cannot do with exceptions of every
        // kind; each one means the same here: no picture, and a warning for the person who runs the shop.
        try {
            if (!$media->isFile($mediaFile)) {
                $this->noPicture('A menu picture was not made: its source is not there.', $mediaFile);

                return null;
            }
            $name = $this->nameOf($media, $mediaFile);
            $shown = $this->pathOf($width, $height, $name);
            $twice = $this->pathOf(2 * $width, 2 * $height, $name);
            if (!$media->isFile($shown) && !$this->draw($media, $mediaFile, $shown, $twice, $width, $height)) {
                $this->noPicture('A menu picture was not made: its source is not a picture.', $mediaFile);

                return null;
            }
            $made = getimagesizefromstring($media->readFile($shown));
            $hasTwice = $media->isFile($twice);
        } catch (\Exception $exception) {
            $this->logger->warning(
                'A menu picture could not be made.',
                ['source' => $mediaFile, 'exception' => $exception]
            );

            return null;
        }
        if ($made === false) {
            $this->noPicture('A menu picture was not made: the file made from it is not a picture.', $mediaFile);

            return null;
        }
        $base = $this->addresses->mediaUrl($storeId);

        return $this->written->picture(
            $base . $shown,
            $hasTwice ? $base . $twice : '',
            $made[0],
            $made[1],
            $alt
        );
    }

    /**
     * Cut the source and make it at the shown size and, when the source is large enough, at twice that size
     *
     * @param WriteInterface $media
     * @param string $source
     * @param string $shown
     * @param string $twice
     * @param int $width
     * @param int $height
     * @return bool False when the source is not a picture of a kind a menu shows
     * @throws \Exception When the image adapter cannot read or write a file
     */
    private function draw(
        WriteInterface $media,
        string $source,
        string $shown,
        string $twice,
        int $width,
        int $height
    ): bool {
        $size = getimagesizefromstring($media->readFile($source));
        if ($size === false || !in_array($size[2], self::TYPES, true)) {
            return false;
        }
        $frame = $this->frames->of($size[0], $size[1], $width, $height);
        $image = $this->images->create();
        $image->open($media->getAbsolutePath($source));
        $image->crop($frame['top'], $frame['left'], $frame['right'], $frame['bottom']);
        if ($frame['twice']) {
            $media->create($this->folderOf(2 * $width, 2 * $height));
            $image->resize(2 * $width, 2 * $height);
            $image->save($media->getAbsolutePath($twice));
        }
        $media->create($this->folderOf($width, $height));
        $image->resize($frame['width'], $frame['height']);
        $image->save($media->getAbsolutePath($shown));

        return true;
    }

    /**
     * Note in the module's own log why a source gave no picture
     *
     * @param string $what
     * @param string $source the source's path in the media folder
     * @return void
     */
    private function noPicture(string $what, string $source): void
    {
        $this->log->record($what, ['source' => $source]);
    }

    /**
     * Whether a path names a file inside the media folder, read as written and again once resolved
     *
     * @param WriteInterface $media
     * @param string $path
     * @return bool
     */
    private function staysInside(WriteInterface $media, string $path): bool
    {
        if ($path === ''
            || str_starts_with($path, '/')
            || str_contains($path, '..')
            || str_contains($path, '\\')
            || preg_match('/[\x00-\x1f]/', $path) === 1
        ) {
            return false;
        }
        $driver = $media->getDriver();
        $root = $driver->getRealPath($media->getAbsolutePath());
        $resolved = $driver->getRealPath($media->getAbsolutePath($path));

        return is_string($root) && is_string($resolved) && str_starts_with($resolved, rtrim($root, '/') . '/');
    }

    /**
     * The name of the files made from a source: changes whenever the source is replaced
     *
     * @param WriteInterface $media
     * @param string $source
     * @return string
     */
    private function nameOf(WriteInterface $media, string $source): string
    {
        $stat = $media->stat($source);
        $fingerprint = [$source];
        foreach (['size', 'mtime'] as $key) {
            $value = $stat[$key] ?? '';
            $fingerprint[] = is_int($value) || is_string($value) ? (string)$value : '';
        }
        $extension = preg_match('/\.([A-Za-z0-9]+)$/D', $source, $match) === 1 ? '.' . strtolower($match[1]) : '';

        return sha1(implode("\n", $fingerprint)) . $extension;
    }

    /**
     * The folder the files of one size are kept in
     *
     * @param int $width
     * @param int $height
     * @return string
     */
    private function folderOf(int $width, int $height): string
    {
        return self::FOLDER . $width . 'x' . $height;
    }

    /**
     * The path of a file of one size
     *
     * @param int $width
     * @param int $height
     * @param string $name
     * @return string
     */
    private function pathOf(int $width, int $height, string $name): string
    {
        return $this->folderOf($width, $height) . '/' . $name;
    }
}
