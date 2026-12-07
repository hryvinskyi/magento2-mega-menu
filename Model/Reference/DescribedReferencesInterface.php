<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\ReferenceDescriptionInterface;

/**
 * What the kinds of reference the shop has say about themselves
 */
interface DescribedReferencesInterface
{
    /**
     * Get the description of every kind of reference that describes itself
     *
     * @return list<ReferenceDescriptionInterface> A kind that describes itself as nothing is left out
     */
    public function describeAll(): array;
}
