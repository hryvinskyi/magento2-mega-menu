<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Catalogue\DefaultStoreViewInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewLocaleInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewScopeInterface;

/**
 * Store views each with a code and a locale of its own, all in website 1; the first one given is the default
 */
class StoreViewMapFake implements StoreViewScopeInterface, StoreViewLocaleInterface, DefaultStoreViewInterface
{
    /**
     * @param array<int, array{string, string}> $views store view → its code and its locale
     */
    public function __construct(private readonly array $views = [1 => ['en', 'en_US']])
    {
    }

    public function codeOf(int $storeId): string
    {
        return $this->views[$storeId][0] ?? throw new \InvalidArgumentException('No store view ' . $storeId);
    }

    public function websiteOf(int $storeId): int
    {
        return 1;
    }

    public function localeOf(int $storeId): string
    {
        return $this->views[$storeId][1] ?? throw new \InvalidArgumentException('No store view ' . $storeId);
    }

    public function defaultStoreId(): int
    {
        return (int)array_key_first($this->views);
    }
}
