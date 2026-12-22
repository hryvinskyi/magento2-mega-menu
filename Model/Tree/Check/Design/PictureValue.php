<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Check\Design;

use Hryvinskyi\MegaMenu\Model\Picture\PicturePath;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * The path of a picture below the media folder, as every picture a part names
 */
class PictureValue implements DesignValueInterface
{
    /**
     * @param PicturePath $paths
     */
    public function __construct(private readonly PicturePath $paths)
    {
    }

    /**
     * @inheritDoc
     */
    public function check(
        FieldDescriptionInterface $field,
        mixed $value,
        string $path,
        array $beside
    ): int|bool|string {
        if (!is_string($value)) {
            throw new InvalidTreeException(__('The path of a picture is expected here.'), $path);
        }
        $this->paths->check($value, $path);

        return $value;
    }
}
