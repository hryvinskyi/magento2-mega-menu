<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

/**
 * Creates ICU collators as the factory the container generates does, without the container
 */
class CollatorFactoryFake extends \CollatorFactory
{
    public function __construct()
    {
    }

    /**
     * @param array<string, mixed> $data
     * @return \Collator
     */
    public function create(array $data = [])
    {
        $locale = $data['locale'] ?? '';

        return new \Collator(is_string($locale) ? $locale : '');
    }
}
