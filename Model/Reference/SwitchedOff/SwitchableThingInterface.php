<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference\SwitchedOff;

use Magento\Framework\Model\AbstractModel;

/**
 * Reads how a menu links to a thing of the shop from the record the shop has just saved
 */
interface SwitchableThingInterface
{
    /**
     * Get the code of the kind of reference that links to the thing
     *
     * @return string
     */
    public function getKind(): string;

    /**
     * Get the identifier such a reference names it by
     *
     * @param AbstractModel $saved
     * @return string
     */
    public function referenceOf(AbstractModel $saved): string;

    /**
     * Get the store views the save is about
     *
     * @param AbstractModel $saved
     * @return list<int> 0 stands for every one
     */
    public function storeIdsOf(AbstractModel $saved): array;
}
