<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Check\Design;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldChoiceInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * One of the values the field offers; a value offered in digits is kept as a whole number
 *
 * A size of 14 is the number 14, and the text "14" is refused: a stored number stays a number, so the storefront
 * prints it without reading it again.
 */
class ChoiceValue implements DesignValueInterface
{
    /**
     * @inheritDoc
     */
    public function check(
        FieldDescriptionInterface $field,
        mixed $value,
        string $path,
        array $beside
    ): int|bool|string {
        $offered = array_map(
            static fn (FieldChoiceInterface $choice): string => $choice->getValue(),
            $field->getChoices()
        );
        if (is_int($value) && in_array((string)$value, $offered, true)) {
            return $value;
        }
        if (is_string($value) && !ctype_digit($value) && in_array($value, $offered, true)) {
            return $value;
        }
        throw new InvalidTreeException(__('One of %1 is expected here.', implode(', ', $offered)), $path);
    }
}
