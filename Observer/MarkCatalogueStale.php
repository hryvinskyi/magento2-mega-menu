<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Observer;

use Hryvinskyi\MegaMenu\Model\Stale\StaleMarksInterface;
use Hryvinskyi\MegaMenu\Model\Write\MenuWritingInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Marks the written menus stale when a category, a CMS page or a CMS block itself was saved, deleted or moved
 *
 * Only the mark is made here, in the request and the transaction of the change; the menus are written by the
 * scheduled pass.
 */
class MarkCatalogueStale implements ObserverInterface
{
    /**
     * @param StaleMarksInterface $marks
     */
    public function __construct(private readonly StaleMarksInterface $marks)
    {
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        $this->marks->mark(MenuWritingInterface::CATALOGUE);
    }
}
