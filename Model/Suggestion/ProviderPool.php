<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderPoolInterface;

class ProviderPool implements ProviderPoolInterface
{
    /**
     * @param array<string|int,ProviderInterface> $providers
     */
    public function __construct(private readonly array $providers = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function available(): ?ProviderInterface
    {
        foreach ($this->providers as $provider) {
            try {
                if ($provider->status()['available']) {
                    return $provider;
                }
            } catch (\Throwable) {
                continue;
            }
        }
        return null;
    }
}
