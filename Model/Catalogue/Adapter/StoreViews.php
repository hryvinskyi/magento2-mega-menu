<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Adapter;

use Hryvinskyi\MegaMenu\Model\Catalogue\DefaultStoreViewInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\ShopStoreViewsInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewLocaleInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewNameInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewPresenceInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewScopeInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Reads a store view's code, name and website, and the shop's default store view, from the store manager, and a store
 * view's locale from the setting the platform's locale resolver names, at the store view's scope
 */
class StoreViews implements
    ShopStoreViewsInterface,
    StoreViewPresenceInterface,
    StoreViewScopeInterface,
    StoreViewLocaleInterface,
    StoreViewNameInterface,
    DefaultStoreViewInterface
{
    /**
     * @param StoreManagerInterface $storeManager
     * @param ScopeConfigInterface $scopeConfig
     * @param ResolverInterface $locales
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly ResolverInterface $locales
    ) {
    }

    /**
     * @inheritDoc
     */
    public function exists(int $storeId): bool
    {
        try {
            $store = $this->storeManager->getStore($storeId);
        } catch (NoSuchEntityException) {
            return false;
        }

        return (int)$store->getId() === $storeId && $store->getCode() !== Store::ADMIN_CODE;
    }

    /**
     * @inheritDoc
     */
    public function codeOf(int $storeId): string
    {
        return (string)$this->storeManager->getStore($storeId)->getCode();
    }

    /**
     * @inheritDoc
     */
    public function websiteOf(int $storeId): int
    {
        return (int)$this->storeManager->getStore($storeId)->getWebsiteId();
    }

    /**
     * @inheritDoc
     */
    public function all(): array
    {
        return $this->idsOf($this->storeManager->getStores());
    }

    /**
     * @inheritDoc
     */
    public function ofWebsite(int $websiteId): array
    {
        return $this->idsOf(array_filter(
            $this->storeManager->getStores(),
            static fn (StoreInterface $store): bool => (int)$store->getWebsiteId() === $websiteId
        ));
    }

    /**
     * @inheritDoc
     */
    public function localeOf(int $storeId): string
    {
        $locale = $this->scopeConfig->getValue(
            (string)$this->locales->getDefaultLocalePath(),
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return is_string($locale) ? $locale : '';
    }

    /**
     * @inheritDoc
     */
    public function nameOf(int $storeId): string
    {
        return (string)$this->storeManager->getStore($storeId)->getName();
    }

    /**
     * @inheritDoc
     */
    public function defaultStoreId(): int
    {
        return (int)$this->storeManager->getDefaultStoreView()?->getId();
    }

    /**
     * The ids of store views, in ascending order
     *
     * @param array<array-key,StoreInterface> $stores
     * @return list<int>
     */
    private function idsOf(array $stores): array
    {
        $ids = array_values(array_map(static fn (StoreInterface $store): int => (int)$store->getId(), $stores));
        sort($ids);

        return $ids;
    }
}
