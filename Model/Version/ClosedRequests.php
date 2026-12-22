<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Removes the request to publish of a menu once its draft leaves nothing to ask for
 *
 * Called inside the transaction that changes the draft, so a request never outlives what it asked about.
 */
class ClosedRequests
{
    /**
     * @param PublishRequestStoreInterface $requests
     * @param UnpublishedChanges $changes
     */
    public function __construct(
        private readonly PublishRequestStoreInterface $requests,
        private readonly UnpublishedChanges $changes
    ) {
    }

    /**
     * The draft was published, now or at a set time: what was asked is done
     *
     * @param int $menuId
     * @return void
     */
    public function draftPublished(int $menuId): void
    {
        $this->requests->remove($menuId);
    }

    /**
     * The draft was saved, or a published version was put in its place
     *
     * What the draft changes is counted only for a menu with a request, so an ordinary save compares no trees.
     *
     * @param int $menuId
     * @param bool $restored Whether a published version was put in its place
     * @return void
     * @throws NoSuchEntityException When a published menu, or its draft, is gone
     */
    public function draftReplaced(int $menuId, bool $restored): void
    {
        if ($this->requests->of($menuId) === null) {
            return;
        }
        if ($restored || $this->changes->of($menuId) === 0) {
            $this->requests->remove($menuId);
        }
    }
}
