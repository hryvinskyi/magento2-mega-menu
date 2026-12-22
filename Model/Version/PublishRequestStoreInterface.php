<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenuApi\Api\Data\Version\PublishRequestInterface;

/**
 * Keeps the request to publish of each menu, at most one of a menu
 *
 * Whoever leaves one reads first, inside the turn that locked the menu's row, so two are never left at once.
 */
interface PublishRequestStoreInterface
{
    /**
     * Get the request of a menu
     *
     * @param int $menuId
     * @return PublishRequestInterface|null
     */
    public function of(int $menuId): ?PublishRequestInterface;

    /**
     * Store the request of a menu that has none
     *
     * @param int $menuId
     * @param string $askedBy
     * @param string $askedAt In UTC, `Y-m-d H:i:s`
     * @return void
     */
    public function insert(int $menuId, string $askedBy, string $askedAt): void;

    /**
     * Remove the request of a menu; a menu with none is left alone
     *
     * @param int $menuId
     * @return void
     */
    public function remove(int $menuId): void;
}
