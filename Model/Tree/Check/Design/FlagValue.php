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
 * Yes; no is the field left out
 */
class FlagValue implements DesignValueInterface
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
        if ($value !== true) {
            throw new InvalidTreeException(__('True or nothing is expected here.'), $path);
        }

        return true;
    }
}
