<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Setup\Patch\Data;

use Hryvinskyi\MegaMenu\Model\Version\VersionStore;
use Hryvinskyi\MegaMenu\Setup\Patch\Data\MarkPublishedVersionsApplied;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * A regular version stored before publishes could be set for a time was applied when it was saved, so the minute job
 * never applies it again; a publish waiting for its time stays waiting
 */
#[DbIsolation(true)]
class MarkPublishedVersionsAppliedTest extends TestCase
{
    private const SAVED_AT = '2020-01-01 00:00:00';

    public function testAVersionPublishedEarlierCountsAsAppliedWhenItWasSavedAndAPublishWaitingStaysWaiting(): void
    {
        $menu = Menus::stored('main-menu', 'Main menu', [1]);
        $resource = Objects::get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $table = $resource->getTableName(VersionStore::TABLE);
        $connection->insert($table, [
            'menu_id' => $menu->getId(),
            'kind' => VersionInterface::KIND_REGULAR,
            'number' => 1,
            'tree' => Menus::parser()->print(Menus::tree(['i_home'])),
            'live_from' => self::SAVED_AT,
            'saved_at' => self::SAVED_AT,
            'saved_by' => 'admin',
        ]);
        $earlier = $connection->fetchOne(
            $connection->select()
                ->from($table, ['version_id'])
                ->where('menu_id = ?', $menu->getId())
                ->where('kind = ?', VersionInterface::KIND_REGULAR)
        );
        self::assertTrue(is_numeric($earlier));
        $earlier = (int)$earlier;
        $waiting = Menus::versionStore()->insertScheduled(
            $menu->getId(),
            2,
            Menus::parser()->print(Menus::tree(['i_home', 'i_sale'])),
            Menus::design(),
            Menus::placement(MenuInterface::PLACE_HEADER, [1]),
            '2030-06-01 10:00:00',
            '2026-01-01 00:00:00',
            'admin',
            ''
        );

        Objects::create(MarkPublishedVersionsApplied::class)->apply();

        $applied = [];
        foreach ([$earlier, $waiting] as $versionId) {
            $row = $connection->fetchRow(
                $connection->select()->from($table, ['applied_at'])->where('version_id = ?', $versionId)
            );
            self::assertIsArray($row);
            $applied[$versionId] = is_string($row['applied_at']) ? $row['applied_at'] : null;
        }
        self::assertSame([$earlier => self::SAVED_AT, $waiting => null], $applied);
    }
}
