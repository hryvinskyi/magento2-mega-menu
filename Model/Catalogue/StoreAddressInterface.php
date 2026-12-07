<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * Where the links and the media files of a store view start
 */
interface StoreAddressInterface
{
    /**
     * The address a store view's links start from
     *
     * The same whether the menu is written by a page request or by a scheduled job: it follows the store view's
     * setting for secure addresses on the storefront, not the request at hand.
     *
     * @param int $storeId
     * @return string Ending in "/", such as `https://shop.example/de/`
     */
    public function baseUrl(int $storeId): string;

    /**
     * The address a store view's media files start from
     *
     * Follows the same setting for secure addresses as baseUrl(), so a scheduled job and a page agree.
     *
     * @param int $storeId
     * @return string Ending in "/", such as `https://shop.example/media/`
     */
    public function mediaUrl(int $storeId): string;

    /**
     * The address the links of the shop's default store view start from: where the shop says it is
     *
     * Follows the same setting for secure addresses as baseUrl().
     *
     * @return string Ending in "/"
     */
    public function defaultBaseUrl(): string;
}
