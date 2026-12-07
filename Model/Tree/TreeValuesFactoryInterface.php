<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;

/**
 * Creates the values a part of a menu's tree holds; it creates and computes nothing else
 */
interface TreeValuesFactoryInterface
{
    /**
     * Values that hold no field
     *
     * @return ValuesInterface
     */
    public function emptyValues(): ValuesInterface;

    /**
     * Values holding these fields
     *
     * @param array<string,mixed> $fields the fields as stored
     * @param array<string,ValuesInterface> $objects the nested objects among them, already read as values
     * @param array<string,list<ValuesInterface>> $lists the lists of objects among them, already read as values
     * @param ValuesInterface $empty what an absent nested object reads as
     * @return ValuesInterface
     */
    public function values(array $fields, array $objects, array $lists, ValuesInterface $empty): ValuesInterface;
}
