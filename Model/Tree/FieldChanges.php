<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\FieldChangeInterface;

/**
 * Lists the fields whose stored values differ between two stored forms of the same thing
 *
 * A field is one name of the stored form, whatever it holds: an object such as a title per store view is one field.
 * An absent field reads as null.
 */
class FieldChanges
{
    /**
     * @param FieldChangeFactoryInterface $factory
     * @param StoredValueEquality $equality
     */
    public function __construct(
        private readonly FieldChangeFactoryInterface $factory,
        private readonly StoredValueEquality $equality
    ) {
    }

    /**
     * List the fields that differ
     *
     * @param array<array-key, mixed> $before
     * @param array<array-key, mixed> $after
     * @return list<FieldChangeInterface> In the order of the second form, then the fields only the first had
     */
    public function between(array $before, array $after): array
    {
        $changes = [];
        foreach (array_keys($after + $before) as $field) {
            $was = $before[$field] ?? null;
            $is = $after[$field] ?? null;
            if (!$this->equality->same($was, $is)) {
                $changes[] = $this->factory->fieldChange((string)$field, $was, $is);
            }
        }

        return $changes;
    }
}
