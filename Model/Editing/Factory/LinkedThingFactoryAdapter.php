<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing\Factory;

use Hryvinskyi\MegaMenu\Model\Editing\LinkedThingFactory;
use Hryvinskyi\MegaMenu\Model\Editing\LinkedThingFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\LinkedThingInterface;

/**
 * Delegates to the generated factory of the things a draft links to
 */
class LinkedThingFactoryAdapter implements LinkedThingFactoryInterface
{
    /**
     * @param LinkedThingFactory $things
     */
    public function __construct(private readonly LinkedThingFactory $things)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(array $reference, string $name, ?string $address, ?int $productCount): LinkedThingInterface
    {
        return $this->things->create([
            'reference' => $reference,
            'name' => $name,
            'address' => $address,
            'productCount' => $productCount,
        ]);
    }
}
