<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

/**
 * What the shop's own records tell about a path of the shop, without a visit
 */
enum PathVerdict
{
    /** Something of the shop answers at the path */
    case Answers;

    /** Nothing of the shop answers at the path: a visitor gets "not found" */
    case Missing;

    /** Only a visit can tell */
    case Undecided;
}
