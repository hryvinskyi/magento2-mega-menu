<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

/**
 * Tells whether two stored values are the same: the order of the names inside an object does not count, the order
 * of a list does
 */
class StoredValueEquality
{
    /**
     * Whether two stored values are the same
     *
     * @param mixed $first Decoded JSON
     * @param mixed $second Decoded JSON
     * @return bool
     */
    public function same(mixed $first, mixed $second): bool
    {
        return $this->canonical($first) === $this->canonical($second);
    }

    /**
     * A value with the names of every object inside it in one order, so equal values compare equal
     *
     * @param mixed $value
     * @return mixed
     */
    private function canonical(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        $canonical = array_map(fn (mixed $inner): mixed => $this->canonical($inner), $value);
        if (!array_is_list($canonical)) {
            ksort($canonical, SORT_STRING);
        }

        return $canonical;
    }
}
