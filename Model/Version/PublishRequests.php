<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Storage\Instant;
use Hryvinskyi\MegaMenu\Model\Storage\TransactionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Version\PublishRequestInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\NothingToPublishException;
use Hryvinskyi\MegaMenuApi\Api\Version\PublishRequestingInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\PublishRequestsInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Leaves a request to publish on a menu's draft, tells which one stands and takes it back
 *
 * A request is left and taken back with the menu's row locked inside one transaction, as the draft is saved and
 * published, so of two people who ask at once the second finds the first's request.
 */
class PublishRequests implements PublishRequestsInterface, PublishRequestingInterface
{
    /**
     * @param PublishRequestStoreInterface $requests
     * @param TransactionInterface $transaction
     * @param MenuLockInterface $menuLocks
     * @param UnpublishedChanges $changes
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly PublishRequestStoreInterface $requests,
        private readonly TransactionInterface $transaction,
        private readonly MenuLockInterface $menuLocks,
        private readonly UnpublishedChanges $changes,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function of(int $menuId): ?PublishRequestInterface
    {
        return $this->requests->of($menuId);
    }

    /**
     * @inheritDoc
     */
    public function ask(int $menuId, string $actor): bool
    {
        return $this->transaction->run(function () use ($menuId, $actor): bool {
            $this->lock($menuId);
            if ($this->requests->of($menuId) !== null) {
                return false;
            }
            if ($this->changes->of($menuId) === 0) {
                throw new NothingToPublishException(
                    __('The draft of menu %1 is the same as what is live now.', $menuId)
                );
            }
            $this->requests->insert($menuId, $actor, $this->clock->now()->format(Instant::FORMAT));

            return true;
        });
    }

    /**
     * @inheritDoc
     */
    public function takeBack(int $menuId, string $actor): bool
    {
        return $this->transaction->run(function () use ($menuId, $actor): bool {
            $this->lock($menuId);
            if ($this->requests->of($menuId)?->getAskedBy() !== $actor) {
                return false;
            }
            $this->requests->remove($menuId);

            return true;
        });
    }

    /**
     * Lock a menu's row
     *
     * @param int $menuId
     * @return void
     * @throws NoSuchEntityException When the menu does not exist
     */
    private function lock(int $menuId): void
    {
        if (!$this->menuLocks->lock($menuId)) {
            throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
        }
    }
}
