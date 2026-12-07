<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference;

use Hryvinskyi\MegaMenuApi\Api\Reference\PortableReferenceInterface;

/**
 * Hands out the kind that moves a reference of a code between shops
 */
interface PortableReferencesInterface
{
    /**
     * Get what moves a reference of this kind between shops
     *
     * @param string $code
     * @return PortableReferenceInterface
     * @throws \InvalidArgumentException When no kind has the code
     */
    public function portableOf(string $code): PortableReferenceInterface;
}
