<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

/**
 * Reads the stored document of a written menu, which is read only where the menu itself is printed
 */
interface WrittenDocumentsInterface
{
    /**
     * Get the stored document of the written menu of a menu and store view
     *
     * @param int $menuId
     * @param int $storeId
     * @return string|null Null when there is none
     */
    public function document(int $menuId, int $storeId): ?string;
}
