<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenuApi\Api\BlockKindInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\KindDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * A kind of block that takes the fields and the kinds of children it is given, and refuses anything else
 *
 * It describes itself as nothing, so a screen leaves a block of it alone.
 *
 * A field named among its references takes a reference of the kinds listed for it only. It declares the references
 * it still works without as it is told. It writes a block the way the test tells it to; without being told, it is
 * not written at all.
 */
class BlockKindFake implements BlockKindInterface
{
    /**
     * @param string $code
     * @param list<string> $fields
     * @param list<string> $childKinds
     * @param (\Closure(PartInterface,WriteContextInterface):?WrittenBlockInterface)|null $write
     * @param list<string> $optionalReferences
     * @param array<string, list<string>> $references field → the kinds of reference it takes
     */
    public function __construct(
        private readonly string $code,
        private readonly array $fields = [],
        private readonly array $childKinds = [],
        private readonly ?\Closure $write = null,
        private readonly array $optionalReferences = [],
        private readonly array $references = []
    ) {
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function check(PartInterface $part, string $path): void
    {
        foreach ($part->getValues()->keys() as $key) {
            if (!in_array($key, $this->fields, true)) {
                throw new InvalidTreeException(__('The block does not take this.'), $path . '.' . $key);
            }
        }
        $stored = $part->getValues()->toArray();
        foreach ($this->references as $field => $kinds) {
            $reference = $stored[$field] ?? null;
            $kind = is_array($reference) ? ($reference['k'] ?? null) : null;
            if ($reference !== null && !in_array($kind, $kinds, true)) {
                throw new InvalidTreeException(__('The block does not refer to this.'), $path . '.' . $field);
            }
        }
        foreach ($part->getChildren() as $index => $child) {
            if (!in_array($child->getKind(), $this->childKinds, true)) {
                throw new InvalidTreeException(
                    __('The block does not hold this.'),
                    sprintf('%s.kids[%d]', $path, $index)
                );
            }
        }
    }

    public function describe(): ?KindDescriptionInterface
    {
        return null;
    }

    public function getOptionalReferences(): array
    {
        return $this->optionalReferences;
    }

    public function write(PartInterface $part, WriteContextInterface $context): ?WrittenBlockInterface
    {
        return $this->write === null ? null : ($this->write)($part, $context);
    }
}
