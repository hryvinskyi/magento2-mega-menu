<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

/**
 * A kind of part that gives a menu its shape — an item, a column, a link of a block — rather than a block of a panel
 *
 * Kinds fill the pool of structural kinds (`PartKinds`, argument `structural`), each found by its code; a kind that
 * may stand among the items, at the top level and in a dropdown, is added there.
 */
interface StructuralKindInterface extends PartKindInterface
{
    /**
     * Get the kind's code, as the `k` field of a part names it
     *
     * @return string
     */
    public function getCode(): string;
}
