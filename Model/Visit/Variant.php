<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Visit;

use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VariantInterface;

/**
 * The parts a class of visits is not shown, and the key those visits share, immutable
 *
 * The key is worked out from the hidden parts alone, so two visits hiding the same parts always share it: '' when
 * nothing is hidden, otherwise the first 16 hexadecimal characters of the SHA-1 of the part identifiers in sorted
 * order, joined by commas (a part identifier holds no comma). The parts are listed in that same order, each once and
 * each as the text it is, so two variants hiding the same parts list them alike. A new instance hides nothing.
 */
class Variant implements VariantInterface
{
    private const KEY_LENGTH = 16;

    /**
     * @var array<string, true>
     */
    private array $hidden = [];

    /**
     * The hidden parts' identifiers, sorted; kept apart from the set, whose keys PHP would turn into numbers where an
     * identifier is all digits
     *
     * @var list<string>
     */
    private array $ids = [];

    /**
     * @var string
     */
    private string $key = '';

    /**
     * A copy hiding these parts
     *
     * @param array<array-key,string> $partIds
     * @return self
     */
    public function withHidden(array $partIds): self
    {
        $ids = array_values(array_unique($partIds));
        sort($ids, SORT_STRING);
        $copy = clone $this;
        $copy->hidden = array_fill_keys($ids, true);
        $copy->ids = $ids;
        $copy->key = $ids === [] ? '' : substr(sha1(implode(',', $ids)), 0, self::KEY_LENGTH);

        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function getKey(): string
    {
        return $this->key;
    }

    /**
     * @inheritDoc
     */
    public function hides(string $partId): bool
    {
        return isset($this->hidden[$partId]);
    }

    /**
     * @inheritDoc
     */
    public function getHidden(): array
    {
        return $this->ids;
    }
}
