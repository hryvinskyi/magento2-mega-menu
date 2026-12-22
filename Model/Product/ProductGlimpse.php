<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Product;

use Hryvinskyi\MegaMenuApi\Api\Data\Product\ProductGlimpseInterface;

/**
 * A product as a screen names it in one store view
 */
class ProductGlimpse implements ProductGlimpseInterface
{
    /**
     * @param int $id
     * @param string $name
     * @param string $url
     * @param string|null $imageUrl
     */
    public function __construct(
        private readonly int $id,
        private readonly string $name,
        private readonly string $url,
        private readonly ?string $imageUrl
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->name;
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
    public function getImageUrl(): ?string
    {
        return $this->imageUrl;
    }
}
