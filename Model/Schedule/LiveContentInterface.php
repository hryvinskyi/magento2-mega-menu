<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Schedule;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * Answers what a stored menu shows at an instant: its live tree with the Design it is shown in
 *
 * A campaign changes the tree and has no Design of its own, so while one runs the menu shows the campaign's tree in
 * the Design of the regular version it changes. Both come from one read of the menu's versions, so the tree and the
 * Design are never taken from two different regular versions.
 */
interface LiveContentInterface
{
    /**
     * The live tree of a menu at an instant, with the Design of the regular version in effect
     *
     * @param int $menuId
     * @param string $instant UTC, `Y-m-d H:i:s`
     * @return array{regularId: int, version: VersionInterface, tree: TreeInterface, design: MenuDesignInterface}|null
     *     The winning version with its content, or null before the first publication
     */
    public function contentAt(int $menuId, string $instant): ?array;
}
