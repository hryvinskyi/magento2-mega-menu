<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\StartingPartInterface;

/**
 * One part an item starts out holding when it is given a submenu
 */
class StartingPart implements StartingPartInterface
{
    /**
     * @var list<StartingPartInterface>
     */
    private readonly array $parts;

    /**
     * @param string $kind
     * @param array<string,mixed> $values
     * @param array<array-key,StartingPartInterface> $parts
     * @param bool $ofItemCategory
     */
    public function __construct(
        private readonly string $kind,
        private readonly array $values = [],
        array $parts = [],
        private readonly bool $ofItemCategory = false
    ) {
        $this->parts = array_values($parts);
    }

    /**
     * @inheritDoc
     */
    public function getKind(): string
    {
        return $this->kind;
    }

    /**
     * @inheritDoc
     */
    public function getValues(): array
    {
        return $this->values;
    }

    /**
     * @inheritDoc
     */
    public function getParts(): array
    {
        return $this->parts;
    }

    /**
     * @inheritDoc
     */
    public function isOfItemCategory(): bool
    {
        return $this->ofItemCategory;
    }
}
