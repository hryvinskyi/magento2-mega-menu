<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference\SwitchedOff;

use Hryvinskyi\MegaMenu\Model\Reference\Kind\CategoryLinkKind;
use Magento\Framework\Model\AbstractModel;

/**
 * A category, which is on or off for every store view, or for the one it was saved in
 */
class SwitchableCategory implements SwitchableThingInterface
{
    private const STORE = 'store_id';

    /**
     * @inheritDoc
     */
    public function getKind(): string
    {
        return CategoryLinkKind::CODE;
    }

    /**
     * @inheritDoc
     */
    public function referenceOf(AbstractModel $saved): string
    {
        $id = $saved->getId();

        return is_numeric($id) ? (string)(int)$id : '';
    }

    /**
     * @inheritDoc
     */
    public function storeIdsOf(AbstractModel $saved): array
    {
        $storeId = $saved->getData(self::STORE);

        return [is_numeric($storeId) ? (int)$storeId : 0];
    }
}
