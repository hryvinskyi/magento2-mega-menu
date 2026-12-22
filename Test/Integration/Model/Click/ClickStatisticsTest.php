<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Click;

use Hryvinskyi\MegaMenu\Model\Click\ClickCleanup;
use Hryvinskyi\MegaMenu\Model\Click\ClickTotalsInterface;
use Hryvinskyi\MegaMenu\Model\Click\LiveMenu;
use Hryvinskyi\MegaMenu\Model\Click\WrittenSnapshotsInterface;
use Hryvinskyi\MegaMenu\Model\Write\PairWriter;
use Hryvinskyi\MegaMenu\Model\Written\WrittenTable;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreClocksFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\UtcClockFake;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickRecorderInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickReportInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickSettingsInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickVersionHistoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickVersionsInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuLookupInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

#[DbIsolation(true)]
class ClickStatisticsTest extends TestCase
{
    private const TREE = '{"v":1,"kids":[{"id":"Bar","k":"item","t":{"*":"Main"},"link":{"k":"url","u":"/bar"},
        "sub":"drop","kids":[{"id":"Child","k":"item","t":{"*":"Child"},"link":{"k":"url","u":"/bar"}}]},
        {"id":"bar","k":"item","t":{"*":"Other"},"link":{"k":"url","u":"/other"}}]}';

    public function testDeletingTheWrittenCampaignCannotCreditAnotherWithTheSameEndUntilRewritten(): void
    {
        $id = Menus::stored('click-overlap-test', 'Sample', [1])->getId();
        $start = '2030-02-01 00:00:00';
        $now = '2030-02-02 12:00:00';
        $end = '2030-02-03 00:00:00';
        $store = Menus::versionStore();
        $store->insertRegular($id, 1, self::TREE, Menus::design(), $start, $start, 'admin', '');
        $earlier = $store->insertCampaign($id, 'Earlier', '[]', $start, $end, $start, 'admin');
        $later = $store->insertCampaign($id, 'Later', '[]', $now, $end, $start, 'admin');
        $this->write($id, $now);
        $rev = Objects::get(WrittenMenuLookupInterface::class)->writtenMenuOf($id, 1)?->getHead()->getRevision();
        self::assertNotNull($rev);
        $recorder = $this->at($now);
        self::assertTrue($recorder->record($id, 1, $rev, 'Bar', 'Child', true));
        $store->deleteCampaign($later);
        self::assertFalse($recorder->record($id, 1, $rev, 'Bar', 'Child', true));
        $this->write($id, $now);
        self::assertTrue($recorder->record($id, 1, $rev, 'Bar', 'Child', true));
        self::assertSame([$earlier, $later], Objects::get(ClickVersionsInterface::class)
            ->ids($id, [1], '2030-02-02', '2030-02-02'));
    }

    public function testAHeadWithoutVersionEvidenceNeedsARefreshBeforeCounting(): void
    {
        $id = Menus::stored('click-legacy-test', 'Sample', [1])->getId();
        $now = '2030-02-01 00:00:00';
        Menus::versionStore()->insertRegular($id, 1, self::TREE, Menus::design(), $now, $now, 'admin', '');
        $this->write($id, $now);
        $rev = Objects::get(WrittenMenuLookupInterface::class)->writtenMenuOf($id, 1)?->getHead()->getRevision();
        self::assertNotNull($rev);
        $resource = Objects::get(ResourceConnection::class);
        $resource->getConnection()->update($resource->getTableName(WrittenTable::NAME), ['flags' => '{}'], [
            'menu_id = ?' => $id, 'store_id = ?' => 1,
        ]);
        $recorder = $this->at($now);
        self::assertFalse($recorder->record($id, 1, $rev, 'Bar', 'Child', false));
        $this->write($id, $now);
        self::assertTrue($recorder->record($id, 1, $rev, 'Bar', 'Child', false));
    }

    public function testACampaignEditedInTheSameSecondCannotReceiveAnIncrementAlreadyInFlight(): void
    {
        $id = Menus::stored('click-edit-test', 'Sample', [1])->getId();
        $now = '2030-02-01 00:00:00';
        $end = '2030-02-02 00:00:00';
        $store = Menus::versionStore();
        $store->insertRegular($id, 1, self::TREE, Menus::design(), $now, $now, 'admin', '');
        $campaign = $store->insertCampaign($id, 'First', '[]', $now, $end, $now, 'admin');
        $this->write($id, $now);
        $rev = Objects::get(WrittenMenuLookupInterface::class)->writtenMenuOf($id, 1)?->getHead()->getRevision();
        self::assertNotNull($rev);
        $totals = Objects::get(ClickTotalsInterface::class);
        $snapshot = Objects::get(WrittenSnapshotsInterface::class)->snapshot($id, 1, $rev, $now);
        self::assertNotNull($snapshot);
        $store->updateCampaign($campaign, 'Second', '[]', $now, $end, $now, 'admin', 2, '');
        self::assertFalse($totals->increment($id, 1, $rev, $snapshot, '2030-02-01', 'Bar', 'Bar', false));
        $this->write($id, $now);
        self::assertFalse($totals->increment($id, 1, $rev, $snapshot, '2030-02-01', 'Bar', 'Bar', false));
        self::assertTrue($this->at($now)->record($id, 1, $rev, 'Bar', 'Bar', false));
    }

    #[Config('hryvinskyi_mega_menu/clicks/keep_months', '13')]
    public function testIdenticalCampaignNeedsATouchAndTotalsSurviveVersionRemovalUntilExpiry(): void
    {
        $report = Objects::get(ClickReportInterface::class);
        $versions = Objects::get(ClickVersionsInterface::class);
        $id = Menus::stored('click-counts-test', 'Sample', [1])->getId();
        $start = '2030-02-01 00:00:00';
        $switch = '2030-02-02 12:00:00';
        $store = Menus::versionStore();
        $regular = $store->insertRegular($id, 1, self::TREE, Menus::design(), $start, $start, 'admin', '');
        $campaign = $store->insertCampaign($id, 'Same', '[]', $switch, '2030-02-03 00:00:00', $start, 'admin');
        $store->insertCampaign($id, 'Undated', '[]', null, null, $start, 'admin');
        $this->write($id, $start);
        $written = Objects::get(WrittenMenuLookupInterface::class)->writtenMenuOf($id, 1);
        self::assertNotNull($written);
        $rev = $written->getHead()->getRevision();
        self::assertTrue($this->at($start)->record($id, 1, $rev, 'Bar', 'Bar', false));
        $before = $this->at('2030-02-02 11:59:59');
        self::assertTrue($before->record($id, 1, $rev, 'Bar', 'Bar', true));
        self::assertTrue($before->record($id, 1, $rev, 'Bar', 'Bar', true));
        self::assertTrue($before->record($id, 1, $rev, 'bar', 'bar', false));
        self::assertTrue($before->record($id, 1, $rev, 'Bar', 'Child', true));
        $after = $this->at($switch);
        self::assertFalse($after->record($id, 1, $rev, 'Bar', 'Bar', true));
        $this->write($id, $switch);
        self::assertTrue($after->record($id, 1, $rev, 'Bar', 'Bar', true));
        self::assertTrue($after->record($id, 1, $rev, 'Bar', 'Bar', false));
        $store->deleteCampaign($campaign);
        self::assertFalse($after->record($id, 1, $rev, 'Bar', 'Bar', false));
        $day = '2030-02-02';
        self::assertSame([$regular, $campaign], $versions->ids($id, [1], $day, $day, true));
        self::assertSame([$regular, $campaign], $versions->ids($id, [1], $day, $day));
        self::assertSame([$regular], $versions->ids($id, [1], '2030-02-01', '2030-02-01', false));
        self::assertSame([], $versions->ids($id, [1], '2030-02-01', '2030-02-01', true));
        self::assertSame([
            ['day' => '2030-02-01', 'phone' => false, 'version' => $regular],
            ['day' => $day, 'phone' => false, 'version' => $regular],
            ['day' => $day, 'phone' => false, 'version' => $campaign],
            ['day' => $day, 'phone' => true, 'version' => $regular],
            ['day' => $day, 'phone' => true, 'version' => $campaign],
        ], Objects::get(ClickVersionHistoryInterface::class)->byDay($id, 1, '2030-02-01', $day));
        self::assertSame('2030-02-01', $report->since($id, [1]));
        self::assertNull($report->since($id, [2]));
        self::assertSame([], $report->daily($id, [], $day, $day));
        self::assertSame([], $report->daily($id, [2], $day, $day));
        self::assertSame([], $report->daily($id + 1, [1], $day, $day));
        self::assertSame([], $report->daily($id, [1], '2030-01-01', '2030-01-31'));
        self::assertSame([], $report->daily($id, [1], '2030-01-01', '2030-02-30'));
        $rows = $report->daily($id, [1], $day, $day);
        self::assertSame([
            ['day' => $day, 'storeId' => 1, 'top' => 'Bar', 'link' => 'Bar', 'phone' => false, 'clicks' => 1],
            ['day' => $day, 'storeId' => 1, 'top' => 'Bar', 'link' => 'Bar', 'phone' => true, 'clicks' => 3],
            ['day' => $day, 'storeId' => 1, 'top' => 'Bar', 'link' => 'Child', 'phone' => true, 'clicks' => 1],
            ['day' => $day, 'storeId' => 1, 'top' => 'bar', 'link' => 'bar', 'phone' => false, 'clicks' => 1],
        ], $rows);
        Objects::create(ClickCleanup::class, [
            'clocks' => new StoreClocksFake(new \DateTimeImmutable('2031-03-02 00:00:00+01:00')),
        ])->execute();
        self::assertSame($day, $report->since($id, [1]));
        self::assertSame($rows, $report->daily($id, [1], $day, $day));
    }

    #[Config('hryvinskyi_mega_menu/clicks/enabled', '0', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config('hryvinskyi_mega_menu/clicks/consent', '0', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config('hryvinskyi_mega_menu/clicks/data_layer', '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheLayerAndConsentKeepTheirOwnValuesWhileCountingIsOff(): void
    {
        $settings = Objects::get(ClickSettingsInterface::class);
        self::assertFalse($settings->enabled(1));
        self::assertFalse($settings->consentRequired(1));
        self::assertTrue($settings->sendToLayer(1));
    }

    private function write(int $id, string $utc): void
    {
        Objects::create(PairWriter::class, ['clock' => new UtcClockFake($utc)])->write($id, 1);
    }

    private function at(string $utc): ClickRecorderInterface
    {
        return Objects::create(ClickRecorderInterface::class, ['live' => Objects::create(LiveMenu::class, [
            'clocks' => new StoreClocksFake(new \DateTimeImmutable($utc, new \DateTimeZone('UTC'))),
        ])]);
    }
}
