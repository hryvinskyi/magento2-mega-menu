<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Observer;

use Hryvinskyi\MegaMenu\Model\Write\LiveChange\LiveChangeReactions;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Hands a change of what a storefront shows of a menu to the written menus' reaction for its reason
 */
class FollowLiveChange implements ObserverInterface
{
    /**
     * @param LiveChangeReactions $reactions
     */
    public function __construct(private readonly LiveChangeReactions $reactions)
    {
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();
        $menuId = $event->getData('menu_id');
        $reason = $event->getData('reason');
        $storeIds = $event->getData('store_ids');
        if (!is_int($menuId) || !is_string($reason) || !is_array($storeIds)) {
            return;
        }
        $this->reactions->react($menuId, $reason, array_values(array_filter($storeIds, 'is_int')));
    }
}
