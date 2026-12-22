<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Observer;

use Hryvinskyi\MegaMenu\Model\Reference\SwitchedOff\SwitchableThingInterface;
use Hryvinskyi\MegaMenu\Model\Reference\SwitchedOff\SwitchFollower;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Model\AbstractModel;

/**
 * Hands a saved page or category to what keeps the moment it was switched off
 */
class FollowSwitching implements ObserverInterface
{
    private const SAVED = 'data_object';
    private const ACTIVE = 'is_active';

    /**
     * @param SwitchFollower $follower
     * @param SwitchableThingInterface $thing What the event saves
     */
    public function __construct(
        private readonly SwitchFollower $follower,
        private readonly SwitchableThingInterface $thing
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        $saved = $observer->getEvent()->getData(self::SAVED);
        if (!$saved instanceof AbstractModel) {
            return;
        }
        $this->follower->saved(
            $this->thing->getKind(),
            $this->thing->referenceOf($saved),
            $this->thing->storeIdsOf($saved),
            $this->switch($saved->getOrigData(self::ACTIVE)),
            $this->switch($saved->getData(self::ACTIVE))
        );
    }

    /**
     * Whether a stored switch is on
     *
     * @param mixed $value
     * @return bool|null Null when nothing is stored
     */
    private function switch(mixed $value): ?bool
    {
        return $value === null ? null : (bool)$value;
    }
}
