<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference;

use Hryvinskyi\MegaMenuApi\Api\Reference\ReferenceResolverInterface;

/**
 * Hands out the kind that answers what a reference of a code is in a store view
 */
interface ReferenceResolversInterface
{
    /**
     * Get what answers a reference of this kind in a store view
     *
     * @param string $code
     * @return ReferenceResolverInterface
     * @throws \InvalidArgumentException When no kind has the code
     */
    public function resolverOf(string $code): ReferenceResolverInterface;
}
