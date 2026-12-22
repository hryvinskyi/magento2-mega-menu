<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\Clock\Api\StoreClocksInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\ShopStoreViewsInterface;
use Hryvinskyi\MegaMenu\Model\Suggestion\Search\SearchTermsInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Psr\Log\LoggerInterface;

class Nightly
{
    /**
     * @param Settings $settings
     * @param MenuRepositoryInterface $menus
     * @param Queue $queue
     * @param Snapshot $snapshots
     * @param ShopStoreViewsInterface $stores
     * @param SearchTermsInterface $terms
     * @param Context $context
     * @param StoreClocksInterface $clocks
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Settings $settings,
        private readonly MenuRepositoryInterface $menus,
        private readonly Queue $queue,
        private readonly Snapshot $snapshots,
        private readonly ShopStoreViewsInterface $stores,
        private readonly SearchTermsInterface $terms,
        private readonly Context $context,
        private readonly StoreClocksInterface $clocks,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Remove the searches older than the window, and queue the menus when the shop looks again every night
     *
     * Old searches go also while suggestions are switched off, so nothing that was counted before stays.
     *
     * @return void
     */
    public function execute(): void
    {
        foreach ($this->stores->all() as $store) {
            [$from] = $this->context->window($this->clocks->forStore($store)->now());
            $this->terms->removeBefore($store, $from);
        }
        if ($this->settings->look() !== 'nightly') {
            return;
        }
        foreach ($this->menus->getList() as $menu) {
            try {
                $stores = $this->snapshots->storesOf($menu->getId());
            } catch (\Throwable $failure) {
                $this->logger->error(
                    'Could not queue suggestions.',
                    ['menu' => $menu->getId(), 'exception' => $failure]
                );
                continue;
            }
            foreach ($stores as $store) {
                try {
                    $this->queue->request($menu->getId(), $store, false, true);
                } catch (\Throwable $failure) {
                    $this->logger->error(
                        'Could not queue suggestions.',
                        ['menu' => $menu->getId(), 'store' => $store, 'exception' => $failure]
                    );
                }
            }
        }
    }
}
