<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Config\MenuScriptInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ScriptAdapterInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ScriptAdaptersInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;

/**
 * The script adapters the storefront modules register, and which of them runs a store view's menu
 *
 * Filled through the container configuration (argument `adapters`); each adapter is found by its own code. The
 * settings name an adapter, or "what the theme uses", which is the default adapter of the store view's theme family.
 *
 * @api
 */
class ScriptAdapters implements ScriptAdaptersInterface
{
    /**
     * @var array<string, ScriptAdapterInterface>
     */
    private array $adapters = [];

    /**
     * @param MenuScriptInterface $config
     * @param ThemeFamiliesInterface $families
     * @param array<array-key,ScriptAdapterInterface> $adapters each found by its own code
     */
    public function __construct(
        private readonly MenuScriptInterface $config,
        private readonly ThemeFamiliesInterface $families,
        array $adapters = []
    ) {
        foreach ($adapters as $adapter) {
            $this->adapters[$adapter->getCode()] = $adapter;
        }
    }

    /**
     * @inheritDoc
     */
    public function ofStore(int $storeId): ?ScriptAdapterInterface
    {
        $code = $this->config->getAdapter($storeId);
        if ($code === self::WHAT_THE_THEME_USES) {
            $code = $this->families->ofStore($storeId)?->getDefaultAdapter();
        }

        return $code === null ? null : $this->adapters[$code] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function all(): array
    {
        return array_values($this->adapters);
    }
}
