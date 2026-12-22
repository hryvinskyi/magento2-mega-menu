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
 * A colour: `#` and six hexadecimal digits, kept in small letters
 */
class ColourValue implements DesignValueInterface
{
    private const PATTERN = '/^#[0-9a-f]{6}$/Di';

    /**
     * @inheritDoc
     */
    public function check(
        FieldDescriptionInterface $field,
        mixed $value,
        string $path,
        array $beside
    ): int|bool|string {
        if (!is_string($value) || !preg_match(self::PATTERN, $value)) {
            throw new InvalidTreeException(__('A colour is "#" and six hexadecimal digits.'), $path);
        }

        return strtolower($value);
    }
}
