<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference;

/**
 * Whether the shop has a kind of reference with a code
 */
interface KnownReferenceKindsInterface
{
    /**
     * Whether a kind of reference has this code
     *
     * @param string $code
     * @return bool
     */
    public function has(string $code): bool;
}
