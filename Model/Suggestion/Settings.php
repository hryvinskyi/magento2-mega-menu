<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Magento\Framework\App\Config\ScopeConfigInterface;

class Settings
{
    private const PREFIX = 'hryvinskyi_mega_menu/suggestions/';

    /**
     * @param ScopeConfigInterface $config
     */
    public function __construct(private readonly ScopeConfigInterface $config)
    {
    }

    /**
     * Read the generation schedule, failing closed for unknown values.
     *
     * @return string
     */
    public function look(): string
    {
        $value = $this->config->getValue(self::PREFIX . 'look');
        return in_array($value, ['nightly', 'asked'], true) ? $value : 'never';
    }

    /**
     * Whether the shop allows generation on request.
     *
     * @return bool
     */
    public function enabled(): bool
    {
        return $this->look() !== 'never';
    }

    /**
     * Whether the merchant enabled a provider.
     *
     * @return bool
     */
    public function ai(): bool
    {
        return $this->enabled() && $this->config->isSetFlag(self::PREFIX . 'ai');
    }

    /**
     * Whether missing translations may be requested.
     *
     * @return bool
     */
    public function translate(): bool
    {
        return $this->config->isSetFlag(self::PREFIX . 'ai_translate');
    }

    /**
     * Whether wording and regrouping may be requested.
     *
     * @return bool
     */
    public function wording(): bool
    {
        return $this->config->isSetFlag(self::PREFIX . 'ai_wording');
    }
}
