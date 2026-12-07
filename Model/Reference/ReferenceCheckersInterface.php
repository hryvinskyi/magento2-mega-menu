<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference;

use Hryvinskyi\MegaMenuApi\Api\Reference\ReferenceCheckInterface;

/**
 * Hands out the kind that checks a reference of a code
 */
interface ReferenceCheckersInterface
{
    /**
     * Get what checks a reference of this kind
     *
     * @param string $code
     * @return ReferenceCheckInterface
     * @throws \InvalidArgumentException When no kind has the code
     */
    public function checkerOf(string $code): ReferenceCheckInterface;
}
