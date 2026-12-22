<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Observer;

use Hryvinskyi\MegaMenu\Model\Stale\Settings\SettingsSavedInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Hands a saved section of the configuration, with its scope and the paths that changed, to one of the module's
 * reactions to it
 */
class FollowSettingsSaved implements ObserverInterface
{
    /**
     * @param SettingsSavedInterface $reaction
     */
    public function __construct(private readonly SettingsSavedInterface $reaction)
    {
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();
        $changed = $event->getData('changed_paths');
        $this->reaction->saved(
            $this->id($event->getData('website')),
            $this->id($event->getData('store')),
            is_array($changed) ? array_values(array_filter($changed, 'is_string')) : null
        );
    }

    /**
     * The id of a scope as the configuration's save names it; null for none
     *
     * @param mixed $scope
     * @return int|null
     */
    private function id(mixed $scope): ?int
    {
        return is_numeric($scope) && (int)$scope > 0 ? (int)$scope : null;
    }
}
