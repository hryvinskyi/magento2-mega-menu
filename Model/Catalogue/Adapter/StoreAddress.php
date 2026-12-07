<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Adapter;

use Hryvinskyi\MegaMenu\Model\Catalogue\StoreAddressInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Reads a store view's base addresses for links and for media files from its configuration
 *
 * The base for links is what the platform gives a page request of the store view: the configured base link address
 * (secure when the storefront is), then `index.php/` when the store view does not use web server rewrites, then the
 * store view's code when the shop puts store codes into addresses. It is built from the configuration alone because
 * a written menu must hold the same addresses whichever process writes it: without rewrites the platform's own base
 * names the script that is running, which is the shop's `index.php` for a page request and for scheduled jobs but
 * the console script's own name for any other console command. The platform's URL modifiers, which act on the
 * request at hand, are left out.
 *
 * The base for media files is the platform's: it names no script whatever process asks for it.
 *
 * A base address left at the installation's placeholder names no address the configuration knows: the platform puts
 * the address of the request in hand in its place, and that address is built from the Host header the client sent.
 * A written menu is stored once for a menu and a store view and served to everyone, so nothing of it may come from
 * one visitor's request: for such a store view the path of the platform's base is kept — it comes from the script
 * the server runs — and the scheme and host are dropped, which leaves addresses every page of the store view can
 * follow.
 */
class StoreAddress implements StoreAddressInterface
{
    /** The script a page request of the shop runs, named in addresses when the web server does not rewrite them. */
    private const ENTRY_SCRIPT = 'index.php';

    /** What stands between the scheme of an address and its host. */
    private const SCHEME_SEPARATOR = '://';

    /**
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(private readonly StoreManagerInterface $storeManager)
    {
    }

    /**
     * @inheritDoc
     */
    public function baseUrl(int $storeId): string
    {
        $store = $this->store($storeId);
        $secure = $store->isFrontUrlSecure();
        $base = (string)$store->getConfig(
            $secure ? Store::XML_PATH_SECURE_BASE_LINK_URL : Store::XML_PATH_UNSECURE_BASE_LINK_URL
        );
        if (str_contains($base, Store::BASE_URL_PLACEHOLDER)) {
            return $this->withoutHost($store->getBaseUrl(UrlInterface::URL_TYPE_LINK, $secure));
        }
        if (!$store->getConfig(Store::XML_PATH_USE_REWRITES)) {
            $base .= self::ENTRY_SCRIPT . '/';
        }
        if ($store->isUseStoreInUrl()) {
            $base .= $store->getCode() . '/';
        }

        return rtrim($base, '/') . '/';
    }

    /**
     * @inheritDoc
     */
    public function mediaUrl(int $storeId): string
    {
        $store = $this->store($storeId);
        $secure = $store->isFrontUrlSecure();
        $media = $store->getBaseUrl(UrlInterface::URL_TYPE_MEDIA, $secure);
        $fromTheRequest = $this->placeholder($store, [
            $secure ? Store::XML_PATH_SECURE_BASE_MEDIA_URL : Store::XML_PATH_UNSECURE_BASE_MEDIA_URL,
            $secure ? Store::XML_PATH_SECURE_BASE_URL : Store::XML_PATH_UNSECURE_BASE_URL,
        ]);

        return $fromTheRequest ? $this->withoutHost($media) : rtrim($media, '/') . '/';
    }

    /**
     * @inheritDoc
     */
    public function defaultBaseUrl(): string
    {
        $default = $this->storeManager->getDefaultStoreView();
        if ($default === null) {
            throw new \UnexpectedValueException('The shop has no default store view.');
        }

        return $this->baseUrl((int)$default->getId());
    }

    /**
     * Whether any of these configured addresses of a store view is still the installation's placeholder
     *
     * @param Store $store
     * @param list<string> $paths Configuration paths of base addresses, each falling back to the next
     * @return bool
     */
    private function placeholder(Store $store, array $paths): bool
    {
        foreach ($paths as $path) {
            if (str_contains((string)$store->getConfig($path), Store::BASE_URL_PLACEHOLDER)) {
                return true;
            }
        }

        return false;
    }

    /**
     * An address as a path alone: what follows the host, with the trailing separator
     *
     * @param string $url
     * @return string
     */
    private function withoutHost(string $url): string
    {
        $afterScheme = strpos($url, self::SCHEME_SEPARATOR);
        $path = $afterScheme === false
            ? $url
            : strstr(substr($url, $afterScheme + strlen(self::SCHEME_SEPARATOR)), '/');

        return rtrim(is_string($path) ? $path : '', '/') . '/';
    }

    /**
     * The store view, as the model that reads its configuration
     *
     * @param int $storeId
     * @return Store
     */
    private function store(int $storeId): Store
    {
        $store = $this->storeManager->getStore($storeId);
        if (!$store instanceof Store) {
            throw new \UnexpectedValueException('The store manager answered with a store view it cannot address.');
        }

        return $store;
    }
}
