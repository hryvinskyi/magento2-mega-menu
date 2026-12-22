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
 * Creates one field whose stored value differs between two versions; it creates and computes nothing else
 */
interface FieldChangeFactoryInterface
{
    /**
     * A field that differs
     *
     * @param string $field
     * @param mixed $before the stored value in the first version, null when absent
     * @param mixed $after the stored value in the second version, null when absent
     * @return FieldChangeInterface
     */
    public function fieldChange(string $field, mixed $before, mixed $after): FieldChangeInterface;
}
