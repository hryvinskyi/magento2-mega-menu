<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference;

use Hryvinskyi\MegaMenuApi\Api\Reference\ReferenceSearchInterface;

/**
 * The kinds of reference the shop has that can look for something
 *
 * One of the roles the pool of kinds hands out, so a kind is registered in one place and whoever searches holds the
 * kinds only in the role it needs. A kind that names nothing to look for is left out rather than asked for an empty
 * answer.
 */
interface SearchedReferencesInterface
{
    /**
     * Get every kind that can search, in the order the kinds are registered
     *
     * @return list<ReferenceSearchInterface>
     */
    public function searches(): array;
}
