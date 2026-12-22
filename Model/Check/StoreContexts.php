<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check;

use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewScopeInterface;
use Hryvinskyi\MegaMenu\Model\Write\WriteContextFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * The store views a menu is checked in, as a menu is written for them
 */
class StoreContexts
{
    /**
     * @param StoreViewScopeInterface $storeViews
     * @param WriteContextFactoryInterface $contexts
     */
    public function __construct(
        private readonly StoreViewScopeInterface $storeViews,
        private readonly WriteContextFactoryInterface $contexts
    ) {
    }

    /**
     * A context for each store view, in the given order
     *
     * @param list<int> $storeIds
     * @return list<WriteContextInterface>
     */
    public function of(array $storeIds): array
    {
        return array_map(
            fn (int $storeId): WriteContextInterface => $this->contexts->context(
                $storeId,
                $this->storeViews->codeOf($storeId),
                $this->storeViews->websiteOf($storeId),
                null
            ),
            $storeIds
        );
    }
}
