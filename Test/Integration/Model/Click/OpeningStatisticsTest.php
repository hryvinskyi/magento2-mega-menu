<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Click;

use Hryvinskyi\MegaMenu\Model\Click\ClickCleanup;
use Hryvinskyi\MegaMenu\Model\Click\LiveMenu;
use Hryvinskyi\MegaMenu\Model\Click\OpeningTable;
use Hryvinskyi\MegaMenu\Model\Click\OpeningTotalsInterface;
use Hryvinskyi\MegaMenu\Model\Click\WrittenSnapshotsInterface;
use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Hryvinskyi\MegaMenu\Model\Write\PairWriter;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreClocksFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\UtcClockFake;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\OpeningRecorderInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\OpeningReportInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuLookupInterface;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

#[DbIsolation(true)]
class OpeningStatisticsTest extends TestCase
{
    private const SWITCH = 'hryvinskyi_mega_menu/clicks/enabled';
    private const START = '2030-02-01 00:00:00';
    private const TREE = '{"v":1,"kids":[{"id":"Bar","k":"item","t":{"*":"Main"},"link":{"k":"url","u":"/bar"},
        "sub":"drop","kids":[{"id":"Child","k":"item","t":{"*":"Child"},"link":{"k":"url","u":"/bar"}}]},
        {"id":"bar","k":"item","t":{"*":"Other"},"link":{"k":"none"},
        "sub":"drop","kids":[{"id":"Kid","k":"item","t":{"*":"Kid"},"link":{"k":"url","u":"/kid"}}]},
        {"id":"Plain","k":"item","t":{"*":"Plain"},"link":{"k":"url","u":"/plain"}}]}';

    #[Config('hryvinskyi_mega_menu/clicks/keep_months', '13')]
    public function testMessagesAddUpByDayAndVersionUntilTheirDaysExpire(): void
    {
        $id = Menus::stored('open-counts-test', 'Sample', [1])->getId();
        $store = Menus::versionStore();
        $regular = $store->insertRegular($id, 1, self::TREE, Menus::design(), self::START, self::START, 'admin', '');
        $switch = '2030-02-02 12:00:00';
        $campaign = $store->insertCampaign($id, 'Same', '[]', $switch, '2030-02-03 00:00:00', self::START, 'admin');
        $rev = $this->write($id, self::START);
        $before = $this->at('2030-02-02 11:59:59');
        self::assertTrue($before->record($id, 1, $rev, [
            'Bar' => ['opens' => 2, 'followed' => 1],
            'bar' => ['opens' => 1, 'followed' => 0],
            'Plain' => ['opens' => 1, 'followed' => 1],
        ], false));
        self::assertTrue($before->record($id, 1, $rev, ['Bar' => ['opens' => 0, 'followed' => 1]], false));
        self::assertTrue($before->record($id, 1, $rev, ['Bar' => ['opens' => 1, 'followed' => 0]], true));
        $after = $this->at($switch);
        self::assertFalse($after->record($id, 1, $rev, ['Bar' => ['opens' => 1, 'followed' => 0]], true));
        $this->write($id, $switch);
        self::assertTrue($after->record($id, 1, $rev, ['Bar' => ['opens' => 4, 'followed' => 0]], true));

        $day = '2030-02-02';
        $rows = [
            ['day' => $day, 'storeId' => 1, 'top' => 'Bar', 'phone' => false, 'opens' => 2, 'followed' => 2],
            ['day' => $day, 'storeId' => 1, 'top' => 'Bar', 'phone' => true, 'opens' => 5, 'followed' => 0],
            ['day' => $day, 'storeId' => 1, 'top' => 'bar', 'phone' => false, 'opens' => 1, 'followed' => 0],
        ];
        $report = Objects::get(OpeningReportInterface::class);
        self::assertSame($rows, $report->daily($id, [1], '2030-02-01', $day));
        self::assertSame([], $report->daily($id, [1], '2030-02-03', '2030-02-04'));
        self::assertSame([], $report->daily($id, [2], $day, $day));
        self::assertSame($day, $report->since($id, [1]));
        self::assertNull($report->since($id, [2]));
        self::assertSame([$regular, $campaign], $this->versions($id));

        $this->cleanup('2031-03-02 00:00:00+01:00');
        self::assertSame($rows, $report->daily($id, [1], $day, $day));
        $this->cleanup('2031-03-03 00:00:00+01:00');
        self::assertNull($report->since($id, [1]));
    }

    public function testNothingIsAddedOnceTheMenuWasWrittenAgain(): void
    {
        $id = Menus::stored('open-stale-test', 'Sample', [1])->getId();
        $store = Menus::versionStore();
        $store->insertRegular($id, 1, self::TREE, Menus::design(), self::START, self::START, 'admin', '');
        $rev = $this->write($id, self::START);
        $snapshot = Objects::get(WrittenSnapshotsInterface::class)->snapshot($id, 1, $rev, self::START);
        self::assertNotNull($snapshot);
        $totals = Objects::get(OpeningTotalsInterface::class);
        $openings = [['top' => 'Bar', 'opens' => 1, 'followed' => 0]];
        self::assertTrue($totals->add($id, 1, $rev, $snapshot, '2030-02-01', $openings, false));
        $this->write($id, '2030-02-01 00:00:05');
        self::assertFalse($totals->add($id, 1, $rev, $snapshot, '2030-02-01', $openings, false));
    }

    public function testTheSwitchDateIsReadFromTheStoredValueUntilALaterOpening(): void
    {
        $config = Objects::get(ReinitableConfigInterface::class);
        $resource = Objects::get(ResourceConnection::class);
        $switch = Objects::get(ClickSwitchInterface::class);
        try {
            Objects::get(WriterInterface::class)->save(self::SWITCH, '0', ScopeInterface::SCOPE_STORES, 1);
            $resource->getConnection()->update(
                $resource->getTableName('core_config_data'),
                ['updated_at' => '2030-02-01 09:00:00'],
                ['path = ?' => self::SWITCH, 'scope = ?' => ScopeInterface::SCOPE_STORES, 'scope_id = ?' => 1]
            );
            $config->reinit();
            self::assertSame('2030-02-01T09:00:00+00:00', $switch->offSince(1)?->format(DATE_ATOM));

            $id = Menus::stored('open-switch-test', 'Sample', [1])->getId();
            $resource->getConnection()->insert($resource->getTableName(OpeningTable::NAME), [
                'menu_id' => $id, 'store_id' => 1, OpeningTable::DAY => '2030-02-02', 'top_key' => 'Bar',
                'phone' => 0, 'version_id' => 1, 'opens' => 1,
            ]);
            self::assertNull($switch->offSince(1));
        } finally {
            Objects::get(WriterInterface::class)->delete(self::SWITCH, ScopeInterface::SCOPE_STORES, 1);
            $config->reinit();
        }
    }

    /**
     * Write the menu at an instant and name the revision the pages carry.
     */
    private function write(int $id, string $utc): string
    {
        Objects::create(PairWriter::class, ['clock' => new UtcClockFake($utc)])->write($id, 1);
        $menu = Objects::get(WrittenMenuLookupInterface::class)->writtenMenuOf($id, 1);
        self::assertNotNull($menu);

        return $menu->getHead()->getRevision();
    }

    private function at(string $utc): OpeningRecorderInterface
    {
        return Objects::create(OpeningRecorderInterface::class, ['live' => Objects::create(LiveMenu::class, [
            'clocks' => new StoreClocksFake(new \DateTimeImmutable($utc, new \DateTimeZone('UTC'))),
        ])]);
    }

    private function cleanup(string $local): void
    {
        Objects::create(ClickCleanup::class, [
            'clocks' => new StoreClocksFake(new \DateTimeImmutable($local)),
        ])->execute();
    }

    /**
     * @return list<int>
     */
    private function versions(int $id): array
    {
        $resource = Objects::get(ResourceConnection::class);
        $db = $resource->getConnection();

        return Objects::get(RowValues::class)->ints($db->fetchCol(
            $db->select()->distinct()->from($resource->getTableName(OpeningTable::NAME), ['version_id'])
                ->where('menu_id = ?', $id)->order('version_id')
        ));
    }
}
