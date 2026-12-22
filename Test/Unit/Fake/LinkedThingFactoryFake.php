<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Editing\LinkedThing;
use Hryvinskyi\MegaMenu\Model\Editing\LinkedThingFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\LinkedThingInterface;

/**
 * Creates the things a draft links to as the generated factory would
 */
class LinkedThingFactoryFake implements LinkedThingFactoryInterface
{
    /**
     * @inheritDoc
     */
    public function create(array $reference, string $name, ?string $address, ?int $productCount): LinkedThingInterface
    {
        return new LinkedThing($reference, $name, $address, $productCount);
    }
}
