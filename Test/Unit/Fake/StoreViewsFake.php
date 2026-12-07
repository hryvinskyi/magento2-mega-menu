<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Catalogue\ShopStoreViewsInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewLocaleInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewPresenceInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewScopeInterface;

/**
 * Every store view has one code, belongs to one website and is written in one locale; the shop has the store views
 * it is given
 */
class StoreViewsFake implements
    ShopStoreViewsInterface,
    StoreViewPresenceInterface,
    StoreViewScopeInterface,
    StoreViewLocaleInterface
{
    /**
     * @param list<int> $storeIds
     * @param array<int, int> $websites store view → its website, for a store view not in the website given above
     */
    public function __construct(
        private readonly string $code = 'de',
        private readonly int $websiteId = 1,
        private readonly string $locale = 'en_US',
        private readonly array $storeIds = [1],
        private readonly array $websites = []
    ) {
    }

    public function exists(int $storeId): bool
    {
        return in_array($storeId, $this->storeIds, true);
    }

    public function codeOf(int $storeId): string
    {
        return $this->code;
    }

    public function websiteOf(int $storeId): int
    {
        return $this->websites[$storeId] ?? $this->websiteId;
    }

    public function all(): array
    {
        return $this->storeIds;
    }

    public function ofWebsite(int $websiteId): array
    {
        return array_values(array_filter(
            $this->storeIds,
            fn (int $storeId): bool => $this->websiteOf($storeId) === $websiteId
        ));
    }

    public function localeOf(int $storeId): string
    {
        return $this->locale;
    }
}
