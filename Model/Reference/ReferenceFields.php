<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\LinkKindInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * Reads and checks the fields of a reference, the ones every kind of reference shares
 *
 * Every reference holds its kind in `k`; each kind declares the fields it takes beside it.
 */
class ReferenceFields
{
    /**
     * The field that names the kind of a reference
     */
    public const KIND = LinkKindInterface::KIND_FIELD;

    /**
     * Refuse a field the kind does not take
     *
     * @param ValuesInterface $reference
     * @param string $kind the code of the kind
     * @param list<string> $fields the fields the kind takes beside `k`
     * @param string $path the place of the reference in the document
     * @return void
     * @throws InvalidTreeException naming the field
     */
    public function only(ValuesInterface $reference, string $kind, array $fields, string $path): void
    {
        foreach ($reference->keys() as $key) {
            if ($key !== self::KIND && !in_array($key, $fields, true)) {
                throw new InvalidTreeException(
                    __('A reference of the kind "%1" does not take the field "%2".', $kind, $key),
                    $this->at($path, $key)
                );
            }
        }
    }

    /**
     * The place of a field of the reference in the document
     *
     * @param string $path the place of the reference
     * @param string $field
     * @return string
     */
    public function at(string $path, string $field): string
    {
        return $path === '' ? $field : $path . '.' . $field;
    }

    /**
     * The reference as it is stored, without anything that is not a text or a whole number
     *
     * @param ValuesInterface $reference
     * @return array<string, string|int>
     */
    public function portable(ValuesInterface $reference): array
    {
        $portable = [];
        foreach ($reference->toArray() as $key => $value) {
            if (is_string($value) || is_int($value)) {
                $portable[$key] = $value;
            }
        }

        return $portable;
    }

    /**
     * A text member of a reference in its portable form
     *
     * @param array<string,string|int> $portable
     * @param string $key
     * @return string '' when it is absent or not a text
     */
    public function text(array $portable, string $key): string
    {
        $value = $portable[$key] ?? '';

        return is_string($value) ? $value : '';
    }
}
