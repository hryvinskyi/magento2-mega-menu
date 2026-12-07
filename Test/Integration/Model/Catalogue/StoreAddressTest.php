<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Catalogue;

use Hryvinskyi\MegaMenu\Model\Catalogue\StoreAddressInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Laminas\Stdlib\Parameters;
use Laminas\Stdlib\ParametersInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Request;
use PHPUnit\Framework\TestCase;

/**
 * The address a store view's links start from, as the real store view and its configuration give it: the same
 * whichever script writes the menu, and what the platform answers to a page request
 */
class StoreAddressTest extends TestCase
{
    private const WEB_SCRIPT = '/var/www/html/pub/index.php';
    private const CONSOLE_SCRIPT = '/var/www/html/bin/magento';
    private const STORE_VIEW = 'default';

    /** @var ParametersInterface<array-key, mixed>|null The request's server values before the test */
    private ?ParametersInterface $server = null;

    protected function setUp(): void
    {
        $server = $this->request()->getServer();
        $this->server = $server instanceof ParametersInterface ? $server : null;
        Objects::get(StoreManagerInterface::class)->reinitStores();
    }

    protected function tearDown(): void
    {
        $this->request()->setServer($this->server ?? new Parameters());
        Objects::get(StoreManagerInterface::class)->reinitStores();
    }

    #[Config(Store::XML_PATH_USE_REWRITES, '0', ScopeInterface::SCOPE_STORE, self::STORE_VIEW)]
    public function testWithoutServerRewritesTheBaseNamesTheShopsEntryScriptWhicheverScriptWritesTheMenu(): void
    {
        $fromTheConsole = $this->baseWrittenUnder(self::CONSOLE_SCRIPT);
        $fromAPage = $this->baseWrittenUnder(self::WEB_SCRIPT);

        self::assertNotSame($this->platformBaseUnder(self::CONSOLE_SCRIPT), $this->platformBaseUnder(self::WEB_SCRIPT));
        $pageRequestBase = $this->platformBaseUnder(self::WEB_SCRIPT);
        self::assertSame(
            ['from the console' => $pageRequestBase, 'from a page' => $pageRequestBase],
            ['from the console' => $fromTheConsole, 'from a page' => $fromAPage]
        );
        self::assertStringEndsWith('/index.php/', $fromTheConsole);
    }

    #[Config(Store::XML_PATH_USE_REWRITES, '1', ScopeInterface::SCOPE_STORE, self::STORE_VIEW)]
    public function testWithServerRewritesTheBaseNamesNoScript(): void
    {
        $fromTheConsole = $this->baseWrittenUnder(self::CONSOLE_SCRIPT);

        self::assertSame($this->platformBaseUnder(self::WEB_SCRIPT), $fromTheConsole);
        self::assertStringNotContainsString('index.php', $fromTheConsole);
    }

    #[
        Config(Store::XML_PATH_USE_REWRITES, '0', ScopeInterface::SCOPE_STORE, self::STORE_VIEW),
        Config(Store::XML_PATH_STORE_IN_URL, '1'),
    ]
    public function testWithStoreCodesInAddressesTheCodeFollowsTheScript(): void
    {
        $fromTheConsole = $this->baseWrittenUnder(self::CONSOLE_SCRIPT);

        self::assertSame($this->platformBaseUnder(self::WEB_SCRIPT), $fromTheConsole);
        self::assertStringEndsWith('/index.php/' . self::STORE_VIEW . '/', $fromTheConsole);
    }

    /**
     * A base address the installation never filled in is answered by the platform from the request's own host, and a
     * written menu is stored once and served to everyone: the host of whoever asked first must not travel into it.
     * What is kept is the path, which comes from the script the server runs.
     */
    #[
        Config(
            Store::XML_PATH_UNSECURE_BASE_LINK_URL,
            Store::BASE_URL_PLACEHOLDER,
            ScopeInterface::SCOPE_STORE,
            self::STORE_VIEW
        ),
        Config(
            Store::XML_PATH_SECURE_BASE_LINK_URL,
            Store::BASE_URL_PLACEHOLDER,
            ScopeInterface::SCOPE_STORE,
            self::STORE_VIEW
        ),
        Config(
            Store::XML_PATH_UNSECURE_BASE_MEDIA_URL,
            Store::BASE_URL_PLACEHOLDER . 'media/',
            ScopeInterface::SCOPE_STORE,
            self::STORE_VIEW
        ),
        Config(
            Store::XML_PATH_SECURE_BASE_MEDIA_URL,
            Store::BASE_URL_PLACEHOLDER . 'media/',
            ScopeInterface::SCOPE_STORE,
            self::STORE_VIEW
        ),
    ]
    public function testABaseLeftAtTheInstallationsPlaceholderIsStoredAsAPathWithoutSchemeOrHost(): void
    {
        $this->runAs(self::WEB_SCRIPT);
        $storeId = (int)Objects::get(StoreManagerInterface::class)->getStore(self::STORE_VIEW)->getId();
        $address = Objects::get(StoreAddressInterface::class);
        $platformLink = $this->platformBaseUnder(self::WEB_SCRIPT, UrlInterface::URL_TYPE_LINK);
        $platformMedia = $this->platformBaseUnder(self::WEB_SCRIPT, UrlInterface::URL_TYPE_MEDIA);

        $written = [$address->baseUrl($storeId), $address->mediaUrl($storeId)];

        self::assertStringContainsString('://', $platformLink . $platformMedia);
        self::assertSame(
            [parse_url($platformLink, PHP_URL_PATH), parse_url($platformMedia, PHP_URL_PATH)],
            $written
        );
        self::assertStringNotContainsString('://', implode('', $written));
        self::assertStringNotContainsString(Store::BASE_URL_PLACEHOLDER, implode('', $written));
    }

    /**
     * The base the menu's writer uses, asked while the request names `$script` as its entry script
     *
     * @param string $script
     * @return string
     */
    private function baseWrittenUnder(string $script): string
    {
        $this->runAs($script);
        $storeId = (int)Objects::get(StoreManagerInterface::class)->getStore(self::STORE_VIEW)->getId();

        return Objects::get(StoreAddressInterface::class)->baseUrl($storeId);
    }

    /**
     * The platform's own base of a store view loaded afresh while the request names `$script`
     *
     * @param string $script
     * @param string $type One of UrlInterface's URL_TYPE_* constants
     * @return string
     */
    private function platformBaseUnder(string $script, string $type = UrlInterface::URL_TYPE_LINK): string
    {
        $this->runAs($script);
        $store = Objects::create(Store::class);
        $store->load(self::STORE_VIEW, 'code');

        return $store->getBaseUrl($type, $store->isFrontUrlSecure());
    }

    private function runAs(string $script): void
    {
        $this->request()->setServer(new Parameters(['SCRIPT_FILENAME' => $script]));
    }

    private function request(): Request
    {
        return Objects::get(Request::class);
    }
}
