<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Check\Design;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * The check of one value of a part's own design, for the fields of one type
 *
 * The field's description is the rule: a value it does not allow is refused with the value's place in the document.
 */
interface DesignValueInterface
{
    /**
     * Get the value as it is kept, or refuse it
     *
     * @param FieldDescriptionInterface $field
     * @param mixed $value Never empty: an empty value is dropped before it is checked
     * @param string $path the place of the value in the document
     * @param array<array-key,mixed> $beside the object the value stands in, as it was read, without its empty values
     * @return int|bool|string
     * @throws InvalidTreeException
     */
    public function check(
        FieldDescriptionInterface $field,
        mixed $value,
        string $path,
        array $beside
    ): int|bool|string;
}
