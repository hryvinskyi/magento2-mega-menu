<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;

/**
 * Creates the changes a campaign lays over a menu's tree; it creates and computes nothing else
 */
interface TreeChangeFactoryInterface
{
    /**
     * A change of a campaign
     *
     * @param string $operation
     * @param string $partId
     * @param ValuesInterface $arguments
     * @return ChangeInterface
     */
    public function change(string $operation, string $partId, ValuesInterface $arguments): ChangeInterface;
}
