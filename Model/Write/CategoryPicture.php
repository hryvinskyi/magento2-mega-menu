<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenu\Model\Picture\PictureWriterInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenPictureInterface;

/**
 * The picture a category's tile shows: the category's own picture, shown at 320 × 320
 */
class CategoryPicture
{
    private const SIZE = 320;

    /**
     * @param PictureWriterInterface $pictures
     */
    public function __construct(private readonly PictureWriterInterface $pictures)
    {
    }

    /**
     * The tile's picture
     *
     * @param CategoryFactInterface $category
     * @param string $alt the alternative text: the name the tile shows
     * @param int $storeId
     * @return WrittenPictureInterface|null Null when the category has no picture or it cannot be made
     */
    public function of(CategoryFactInterface $category, string $alt, int $storeId): ?WrittenPictureInterface
    {
        $image = $category->getImage();

        return $image === '' ? null : $this->pictures->make($storeId, $image, self::SIZE, self::SIZE, $alt);
    }
}
