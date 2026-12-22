<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenu\Model\Tree\FieldChanges;
use Hryvinskyi\MegaMenuApi\Api\Menu\DesignChangeListInterface;

/**
 * Lists the fields that differ between two Designs of a menu; each name of the stored form is one field
 */
class DesignChangeList implements DesignChangeListInterface
{
    /**
     * @param FieldChanges $fields
     */
    public function __construct(private readonly FieldChanges $fields)
    {
    }

    /**
     * @inheritDoc
     */
    public function between(array $from, array $to): array
    {
        return $this->fields->between($from, $to);
    }
}
