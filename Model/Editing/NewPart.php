<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\NewPartInterface;

/**
 * A part worked out for a screen to put into a tree, with no identifier of its own
 */
class NewPart implements NewPartInterface
{
    /**
     * @param string $kind
     * @param array<string,mixed> $values the part's own fields, in the stored form
     * @param list<NewPartInterface> $parts the parts standing inside it, in order
     */
    public function __construct(
        private readonly string $kind,
        private readonly array $values,
        private readonly array $parts = []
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
}
