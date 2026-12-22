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
 * One field whose stored value differs between two versions, immutable
 *
 * Created empty and given its values afterwards, never as constructor arguments: the values are stored data, and the
 * generated factory would read a nested `instance` or `argument` key as wiring, and drop a passed null in compiled
 * mode.
 */
class FieldChange implements FieldChangeInterface
{
    private string $field = '';
    private mixed $before = null;
    private mixed $after = null;

    /**
     * A copy holding a field and its values
     *
     * @param string $field
     * @param mixed $before the stored value in the first version, null when absent
     * @param mixed $after the stored value in the second version, null when absent
     * @return self
     */
    public function withValues(string $field, mixed $before, mixed $after): self
    {
        $copy = clone $this;
        $copy->field = $field;
        $copy->before = $before;
        $copy->after = $after;

        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function getField(): string
    {
        return $this->field;
    }

    /**
     * @inheritDoc
     */
    public function getBefore(): mixed
    {
        return $this->before;
    }

    /**
     * @inheritDoc
     */
    public function getAfter(): mixed
    {
        return $this->after;
    }
}
