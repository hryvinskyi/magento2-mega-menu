<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Storage;

use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * Reads the id the database gave the row a connection inserted last
 */
class LastInsertedId
{
    /**
     * Get the id of the row the connection inserted last
     *
     * @param AdapterInterface $connection
     * @return int
     * @throws \LogicException When the connection inserted no row with an id
     */
    public function of(AdapterInterface $connection): int
    {
        $id = $connection->fetchOne('SELECT LAST_INSERT_ID()');
        if (!is_numeric($id) || (int)$id === 0) {
            throw new \LogicException('The connection inserted no row with an id.');
        }

        return (int)$id;
    }
}
