<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenPictureInterface;

/**
 * A picture of a written menu, immutable
 *
 * A new instance shows nothing; what it shows arrives through withData(), which answers a filled copy.
 */
class WrittenPicture implements WrittenPictureInterface
{
    /**
     * @var string
     */
    private string $url = '';

    /**
     * @var string
     */
    private string $url2x = '';

    /**
     * @var int
     */
    private int $width = 0;

    /**
     * @var int
     */
    private int $height = 0;

    /**
     * @var string
     */
    private string $alt = '';

    /**
     * A copy showing this picture
     *
     * @param string $url
     * @param string $url2x
     * @param int $width
     * @param int $height
     * @param string $alt
     * @return self
     */
    public function withData(string $url, string $url2x, int $width, int $height, string $alt): self
    {
        $copy = clone $this;
        $copy->url = $url;
        $copy->url2x = $url2x;
        $copy->width = $width;
        $copy->height = $height;
        $copy->alt = $alt;

        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function getUrl(): string
    {
        return $this->url;
    }

    /**
     * @inheritDoc
     */
    public function getUrl2x(): string
    {
        return $this->url2x;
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
    public function getAlt(): string
    {
        return $this->alt;
    }
}
