<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference;

use Hryvinskyi\MegaMenuApi\Api\Data\Reference\ReferenceMatchInterface;

/**
 * One thing of the shop a search found, immutable
 */
class ReferenceMatch implements ReferenceMatchInterface
{
    /**
     * @param string $kind
     * @param string $label
     * @param array<string,string|int> $reference
     * @param string $name
     * @param string $path
     */
    public function __construct(
        private readonly string $kind,
        private readonly string $label,
        private readonly array $reference,
        private readonly string $name,
        private readonly string $path = ''
    ) {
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
    public function getLabel(): string
    {
        return $this->label;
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
    public function getPath(): string
    {
        return $this->path;
    }
}
