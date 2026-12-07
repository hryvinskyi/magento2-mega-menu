<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu\Factory;

use Hryvinskyi\MegaMenu\Model\Menu\NewMenuFactory;
use Hryvinskyi\MegaMenuApi\Api\Data\NewMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\NewMenuFactoryInterface;

/**
 * Delegates to the generated factory of requests for a new menu
 *
 * The request is created empty and filled afterwards: what a person typed never travels to the generated factory,
 * which reads a nested `instance` or `argument` key of an array argument as wiring.
 */
class NewMenuFactoryAdapter implements NewMenuFactoryInterface
{
    /**
     * @param NewMenuFactory $requests
     */
    public function __construct(private readonly NewMenuFactory $requests)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        string $name,
        string $place,
        array $storeIds,
        string $seed = 'catalogue',
        ?int $copyOf = null
    ): NewMenuInterface {
        return $this->requests->create()->withRequest($name, $place, $storeIds, $seed, $copyOf);
    }
}
