<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\LinkedThingInterface;

/**
 * Creates the things a screen is told a menu's draft links to
 */
interface LinkedThingFactoryInterface
{
    /**
     * One thing of the shop a draft links to, in one store view
     *
     * @param array<string, string|int> $reference the reference as the tree holds it
     * @param string $name what the store view calls it
     * @param string|null $address the address of its page; null when it has none
     * @param int|null $productCount the products its page lists; null for a thing that is no category
     * @return LinkedThingInterface
     */
    public function create(array $reference, string $name, ?string $address, ?int $productCount): LinkedThingInterface;
}
