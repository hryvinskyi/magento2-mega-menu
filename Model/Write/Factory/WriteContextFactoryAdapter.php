<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\Factory;

use Hryvinskyi\MegaMenu\Model\Write\WriteContextFactory;
use Hryvinskyi\MegaMenu\Model\Write\WriteContextFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * Delegates to the generated factory of the facts of a write, creating them empty and filling them
 */
class WriteContextFactoryAdapter implements WriteContextFactoryInterface
{
    /**
     * @param WriteContextFactory $contexts
     */
    public function __construct(private readonly WriteContextFactory $contexts)
    {
    }

    /**
     * @inheritDoc
     */
    public function context(
        int $storeId,
        string $storeCode,
        int $websiteId,
        ?int $tabCategoryId,
        bool $emptyParts = false
    ): WriteContextInterface {
        return $this->contexts->create()->withData($storeId, $storeCode, $websiteId, $tabCategoryId, $emptyParts);
    }
}
