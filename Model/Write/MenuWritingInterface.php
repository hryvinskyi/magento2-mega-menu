<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\ExpressionTree\Api\Exception\InvalidExpressionException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Writes menus for a reason: what the module's own callers use
 *
 * Each call writes the live menu of the store views it names, stores what changed, purges once the tags of the
 * parts that changed, and, while the log setting is on, records one line for the menu: its identifier, the store
 * views whose written menu changed, the reason and the tags cleaned. A publish and a switch are recorded even when
 * no written menu changed.
 */
interface MenuWritingInterface
{
    public const PUBLISHED = 'published';
    public const PLACED = 'placed';
    public const RENAMED = 'renamed';
    public const SWITCHED = 'switched';

    /**
     * A campaign or a publish set for a later time was saved, changed or taken back: what is live stays the same
     */
    public const PLANNED = 'planned';
    public const CATALOGUE = 'catalogue';
    public const AVAILABILITY = 'availability';
    public const SETTINGS = 'settings';
    public const NIGHTLY = 'nightly';
    public const FIRST_REQUEST = 'first request';
    public const REQUESTED = 'requested';

    /**
     * Write a menu for store views
     *
     * @param int $menuId
     * @param list<int> $storeIds
     * @param string $reason One of this interface's reasons
     * @param list<string> $purgedAlready Tags whoever announced the change has purged already: not purged again, and
     *        named in the line of the log
     * @param callable(int,\Throwable):void|null $onFailure Given a store view whose write failed and why; the
     *        other store views are still written. Without it, the first failure is thrown
     * @return list<int> The store views whose written menu changed, in ascending order
     * @throws NoSuchEntityException When the menu does not exist
     * @throws InvalidExpressionException When a display rule of the live tree is not one about a visit
     * @throws \JsonException When a text of the menu cannot be encoded
     */
    public function writeFor(
        int $menuId,
        array $storeIds,
        string $reason,
        array $purgedAlready = [],
        ?callable $onFailure = null
    ): array;

    /**
     * Write every written menu again, and the menu of every store view whose header shows one
     *
     * @param string $reason One of this interface's reasons
     * @param callable(int,int|null,\Throwable):void|null $onFailure Given a menu and a store view whose write failed,
     *        or a menu and null when the menu could not be read at all, and why; the other menus and store views are
     *        still written. Without it, the first failure is thrown
     * @return int How many written menus changed
     * @throws NoSuchEntityException When a menu disappears while it is written
     * @throws InvalidExpressionException When a display rule of a live tree is not one about a visit
     * @throws \JsonException When a text of a menu cannot be encoded
     */
    public function writeEvery(string $reason, ?callable $onFailure = null): int;
}
