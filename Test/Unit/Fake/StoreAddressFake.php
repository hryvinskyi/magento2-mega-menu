<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Catalogue\StoreAddressInterface;

/**
 * Every store view's links start from one address, the default store view's included, and its media files from that
 * address's `media/`
 */
class StoreAddressFake implements StoreAddressInterface
{
    public function __construct(private readonly string $base = 'https://shop.test/de/')
    {
    }

    public function baseUrl(int $storeId): string
    {
        return $this->base;
    }

    public function mediaUrl(int $storeId): string
    {
        return $this->base . 'media/';
    }

    public function defaultBaseUrl(): string
    {
        return $this->base;
    }
}
