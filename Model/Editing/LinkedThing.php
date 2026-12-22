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
 * One thing of the shop a menu's draft links to, as a screen names it in one store view
 */
class LinkedThing implements LinkedThingInterface
{
    /**
     * @param array<string, string|int> $reference
     * @param string $name
     * @param string|null $address
     * @param int|null $productCount
     */
    public function __construct(
        private readonly array $reference,
        private readonly string $name,
        private readonly ?string $address,
        private readonly ?int $productCount
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getReference(): array
    {
        return $this->reference;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    public function getAddress(): ?string
    {
        return $this->address;
    }

    /**
     * @inheritDoc
     */
    public function getProductCount(): ?int
    {
        return $this->productCount;
    }
}
