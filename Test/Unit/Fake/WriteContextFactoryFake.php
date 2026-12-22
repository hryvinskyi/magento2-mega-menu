<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Write\WriteContext;
use Hryvinskyi\MegaMenu\Model\Write\WriteContextFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * Builds the facts of a write, as the generated factory does in the shop
 */
class WriteContextFactoryFake implements WriteContextFactoryInterface
{
    public function context(
        int $storeId,
        string $storeCode,
        int $websiteId,
        ?int $tabCategoryId,
        bool $emptyParts = false
    ): WriteContextInterface {
        return (new WriteContext())->withData($storeId, $storeCode, $websiteId, $tabCategoryId, $emptyParts);
    }
}
