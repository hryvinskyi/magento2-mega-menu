<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Picture;

use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\PictureFileInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\PictureFilesInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use PHPUnit\Framework\TestCase;

/**
 * A picture of the media folder as the screen that offers it reads it, through the container and the real media
 * folder: its own size and its weight; nothing for a file a menu would not show
 */
class PictureFilesTest extends TestCase
{
    /**
     * @var WriteInterface
     */
    private WriteInterface $media;

    /**
     * @var list<string> paths in the media folder to remove after the test
     */
    private array $made = [];

    /**
     * @var list<string> absolute paths outside the media folder to remove after the test
     */
    private array $outside = [];

    protected function setUp(): void
    {
        $this->media = Objects::get(Filesystem::class)->getDirectoryWrite(DirectoryList::MEDIA);
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->made) as $path) {
            if ($this->media->isExist($path)) {
                $this->media->delete($path);
            }
        }
        foreach ($this->outside as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function testAPictureIsReadWithItsOwnSizeAndItsWeight(): void
    {
        $folder = $this->folder('wysiwyg');
        $this->png($this->media->getAbsolutePath($folder . '/weekender.png'), 120, 150);

        $file = Objects::get(PictureFilesInterface::class)->of($folder . '/weekender.png');

        self::assertSame(
            [120, 150, $this->media->stat($folder . '/weekender.png')['size'] ?? null],
            $file === null ? null : [$file->getWidth(), $file->getHeight(), $file->getBytes()]
        );
    }

    public function testAFileAMenuWouldNotShowIsReadAsNothing(): void
    {
        $shown = $this->folder('mega_menu');
        $elsewhere = $this->folder('tmp');
        $this->media->writeFile($shown . '/text.jpg', 'not a picture');
        $this->png($this->media->getAbsolutePath($elsewhere . '/beside.png'), 12, 15);
        $outside = dirname(rtrim($this->media->getAbsolutePath(), '/')) . '/mega-menu-' . bin2hex(random_bytes(6))
            . '.png';
        $this->outside[] = $outside;
        $this->png($outside, 12, 15);
        symlink($outside, $this->media->getAbsolutePath($shown . '/linked.png'));
        $files = Objects::get(PictureFilesInterface::class);

        self::assertSame(
            [
                'a file that is no picture' => null,
                'a file that is not there' => null,
                'a picture in a folder a menu shows no picture from' => null,
                'a link to a picture outside the media folder' => null,
            ],
            array_map(
                static fn (string $path): ?PictureFileInterface => $files->of($path),
                [
                    'a file that is no picture' => $shown . '/text.jpg',
                    'a file that is not there' => $shown . '/missing.jpg',
                    'a picture in a folder a menu shows no picture from' => $elsewhere . '/beside.png',
                    'a link to a picture outside the media folder' => $shown . '/linked.png',
                ]
            )
        );
    }

    /**
     * A folder of the test's own below a folder of the media folder, removed after the test
     */
    private function folder(string $in): string
    {
        $folder = $in . '/mega-menu-test-' . bin2hex(random_bytes(6));
        $this->media->create($folder);
        $this->made[] = $folder;

        return $folder;
    }

    /**
     * Write a black picture of a size to a file
     *
     * @param string $file
     * @param positive-int $width
     * @param positive-int $height
     */
    private function png(string $file, int $width, int $height): void
    {
        $image = imagecreatetruecolor($width, $height);
        self::assertNotFalse($image);
        imagepng($image, $file);
    }
}
