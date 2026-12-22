<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Setup\Patch\Data;

use Hryvinskyi\MegaMenu\Model\Version\VersionStore;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Records every regular version published at once as applied when it was saved
 *
 * A regular version whose placement has not been applied waits for the every-minute job. The versions stored before
 * publishes could be set for a time were published at once and carry no placement of their own: they count as
 * applied when they were saved, so the job never applies them again. A version that carries a placement is one set
 * for a time and is left waiting.
 */
class MarkPublishedVersionsApplied implements DataPatchInterface
{
    /**
     * @param ModuleDataSetupInterface $setup
     */
    public function __construct(private readonly ModuleDataSetupInterface $setup)
    {
    }

    /**
     * @inheritDoc
     */
    public function apply(): self
    {
        $connection = $this->setup->getConnection();
        $connection->query(
            sprintf(
                'UPDATE %s SET %s = %s WHERE %s = ? AND %s IS NULL AND %s IS NULL',
                $connection->quoteIdentifier($this->setup->getTable(VersionStore::TABLE)),
                $connection->quoteIdentifier('applied_at'),
                $connection->quoteIdentifier('saved_at'),
                $connection->quoteIdentifier('kind'),
                $connection->quoteIdentifier('applied_at'),
                $connection->quoteIdentifier('placement')
            ),
            [VersionInterface::KIND_REGULAR]
        );

        return $this;
    }

    /**
     * @inheritDoc
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getAliases(): array
    {
        return [];
    }
}
