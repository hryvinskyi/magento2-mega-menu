<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Catalogue;

use Hryvinskyi\MegaMenu\Model\Catalogue\Adapter\CategoryImage;
use Magento\Catalog\Model\Category\FileInfo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A category's picture reaches the menu as its path in the media folder, whichever form the shop stored it in
 */
class CategoryImageTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function stored(): array
    {
        return [
            'no picture' => ['', ''],
            'a file name, kept in the category pictures folder' => ['bags.jpg', 'catalog/category/bags.jpg'],
            'a path inside the media folder' => ['/media/catalog/category/bags.jpg', 'catalog/category/bags.jpg'],
            'a path outside the media folder' => ['/static/bags.jpg', ''],
        ];
    }

    #[DataProvider('stored')]
    public function testThePicturesPathInTheMediaFolder(string $stored, string $path): void
    {
        $files = $this->createStub(FileInfo::class);
        $files->method('isBeginsWithMediaDirectoryPath')
            ->willReturnCallback(static fn (string $file): bool => str_starts_with($file, '/media/'));
        $files->method('getRelativePathToMediaDirectory')
            ->willReturnCallback(static fn (string $file): string => substr($file, strlen('/media')));

        self::assertSame($path, (new CategoryImage($files))->pathOf($stored));
    }
}
