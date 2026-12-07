<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Picture;

use Hryvinskyi\MegaMenu\Model\Picture\PictureWriterInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\RecordingLogger;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\Framework\Image\Adapter\AdapterInterface;
use Magento\Framework\Image\AdapterFactory;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LogLevel;
use PHPUnit\Framework\TestCase;

/**
 * Pictures made by the platform's image adapter from sources in the media folder, into the media folder
 *
 * Each test puts its sources in a folder of its own below `mega_menu/` and removes that folder and every file it
 * made afterwards. The platform's logger is a recording one.
 */
class PictureWriterTest extends TestCase
{
    private const STORE = 1;

    /**
     * @var WriteInterface
     */
    private WriteInterface $media;

    /**
     * @var string the test's own folder of sources, in the media folder
     */
    private string $folder;

    /**
     * @var RecordingLogger
     */
    private RecordingLogger $logger;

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
        $this->folder = 'mega_menu/test-' . bin2hex(random_bytes(6));
        $this->media->create($this->folder);
        $this->logger = new RecordingLogger();
    }

    protected function tearDown(): void
    {
        foreach ($this->made as $path) {
            if ($this->media->isFile($path)) {
                $this->media->delete($path);
            }
        }
        $this->media->delete($this->folder);
        foreach ($this->outside as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function testASourceTwiceTheShownSizeOrLargerGivesAFileOfTheShownSizeAndOneOfTwiceThatSize(): void
    {
        $source = $this->source('summer.jpg', 1200, 1500);

        $picture = $this->writer()->make(self::STORE, $source, 300, 375, 'A summer dress');

        self::assertNotNull($picture);
        self::assertSame(
            [300, 375, 'A summer dress'],
            [$picture->getWidth(), $picture->getHeight(), $picture->getAlt()]
        );
        self::assertMatchesRegularExpression('~mega_menu/cache/300x375/[0-9a-f]{40}\.jpg$~', $picture->getUrl());
        self::assertSame([300, 375], $this->sizeOnDisk($picture->getUrl()));
        self::assertSame(
            str_replace('/300x375/', '/600x750/', $picture->getUrl()),
            $picture->getUrl2x()
        );
        self::assertSame([600, 750], $this->sizeOnDisk($picture->getUrl2x()));
    }

    public function testASourceSmallerThanTwiceTheShownSizeGivesNoTwiceSizeFile(): void
    {
        $source = $this->source('small.jpg', 400, 500);

        $picture = $this->writer()->make(self::STORE, $source, 300, 375, '');

        self::assertNotNull($picture);
        self::assertSame([300, 375], $this->sizeOnDisk($picture->getUrl()));
        self::assertSame('', $picture->getUrl2x());
        self::assertFalse($this->media->isFile(
            str_replace('/300x375/', '/600x750/', $this->pathOf($picture->getUrl()))
        ));
    }

    public function testAnUnchangedSourceIsNotMadeAgainAndAReplacedOneGivesANewFile(): void
    {
        $source = $this->source('again.png', 1200, 1500);
        $first = $this->writer()->make(self::STORE, $source, 300, 375, '');
        self::assertNotNull($first);
        $made = $this->media->getAbsolutePath($this->pathOf($first->getUrl()));
        touch($made, 946684800);
        clearstatcache();

        $second = $this->writer()->make(self::STORE, $source, 300, 375, '');

        self::assertSame($first->getUrl(), $second?->getUrl());
        clearstatcache();
        self::assertSame(946684800, filemtime($made));

        $replaced = $this->source('again.png', 900, 1500);
        touch($this->media->getAbsolutePath($replaced), time() + 60);
        clearstatcache();
        $third = $this->writer()->make(self::STORE, $replaced, 300, 375, '');

        self::assertNotNull($third);
        $this->pathOf($third->getUrl());
        self::assertNotSame($first->getUrl(), $third->getUrl());
    }

    public function testAMissingSourceOrAFileThatIsNoPictureGivesNoPicture(): void
    {
        $this->media->writeFile($this->folder . '/text.jpg', 'not a picture');

        self::assertNull($this->writer()->make(self::STORE, $this->folder . '/none.jpg', 300, 375, ''));
        self::assertNull($this->writer()->make(self::STORE, $this->folder . '/text.jpg', 300, 375, ''));
        self::assertSame([], $this->logger->entries);
    }

    public function testAPictureTheImageAdapterFailsToMakeGivesNoPictureAndOneWarningNamingItsSource(): void
    {
        $source = $this->source('broken.jpg', 1200, 1500);
        $failure = new \RuntimeException('The adapter cannot read this file.');
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('open')->willThrowException($failure);
        $images = $this->createStub(AdapterFactory::class);
        $images->method('create')->willReturn($adapter);

        $picture = $this->writer($images)->make(self::STORE, $source, 300, 375, '');

        self::assertNull($picture);
        self::assertSame(
            [[LogLevel::WARNING, $source, $failure]],
            array_map(static fn (array $entry): array => [
                $entry['level'],
                $entry['context']['source'] ?? null,
                $entry['context']['exception'] ?? null,
            ], $this->logger->entries)
        );
    }

    public function testAPathThatLeadsOutOfTheMediaFolderGivesNoPicture(): void
    {
        $outside = dirname(rtrim($this->media->getAbsolutePath(), '/')) . '/mega-menu-' . bin2hex(random_bytes(6))
            . '.jpg';
        $this->outside[] = $outside;
        $this->jpeg($outside, 1200, 1500);
        symlink($outside, $this->media->getAbsolutePath($this->folder . '/linked.jpg'));
        $climbing = $this->folder . '/../../../' . basename($outside);

        self::assertNull($this->writer()->make(self::STORE, $this->folder . '/linked.jpg', 300, 375, ''));
        self::assertNull($this->writer()->make(self::STORE, $climbing, 300, 375, ''));
    }

    /**
     * The picture writer as the container builds it, with the recording logger and, when given, another image
     * adapter factory
     */
    private function writer(?AdapterFactory $images = null): PictureWriterInterface
    {
        $arguments = ['logger' => $this->logger];
        if ($images !== null) {
            $arguments['images'] = $images;
        }

        return Objects::create(PictureWriterInterface::class, $arguments);
    }

    /**
     * Put a picture of a size into the test's folder
     *
     * @return string its path in the media folder
     */
    private function source(string $name, int $width, int $height): string
    {
        $path = $this->folder . '/' . $name;
        $this->jpeg($this->media->getAbsolutePath($path), $width, $height, str_ends_with($name, '.png'));

        return $path;
    }

    private function jpeg(string $file, int $width, int $height, bool $png = false): void
    {
        $image = imagecreatetruecolor(max(1, $width), max(1, $height));
        self::assertNotFalse($image);
        $png ? imagepng($image, $file) : imagejpeg($image, $file);
    }

    /**
     * The width and height of the file at an address of the media folder, as read from the disk
     *
     * @return list<int>
     */
    private function sizeOnDisk(string $url): array
    {
        $size = getimagesize($this->media->getAbsolutePath($this->pathOf($url)));
        self::assertNotFalse($size);

        return [$size[0], $size[1]];
    }

    /**
     * The path in the media folder of an address of the store view's media folder; remembered for removal
     */
    private function pathOf(string $url): string
    {
        $store = Objects::get(StoreManagerInterface::class)->getStore(self::STORE);
        self::assertInstanceOf(Store::class, $store);
        $base = $store->getBaseUrl(UrlInterface::URL_TYPE_MEDIA, $store->isFrontUrlSecure());
        if ($base === '') {
            self::fail('The store view has no address for its media files.');
        }
        self::assertStringStartsWith($base, $url);
        $path = substr($url, strlen($base));
        $this->made[] = $path;
        $this->made[] = str_replace('/300x375/', '/600x750/', $path);

        return $path;
    }
}
