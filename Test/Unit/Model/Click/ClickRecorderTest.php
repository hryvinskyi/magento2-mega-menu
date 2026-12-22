<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Click;

use Hryvinskyi\MegaMenu\Model\Catalogue\ProductGlimpsesInterface;
use Hryvinskyi\MegaMenu\Model\Click\ClickLinks;
use Hryvinskyi\MegaMenu\Model\Click\ClickRecorder;
use Hryvinskyi\MegaMenu\Model\Click\ClickTotalsInterface;
use Hryvinskyi\MegaMenu\Model\Click\ClickVersion;
use Hryvinskyi\MegaMenu\Model\Click\LiveMenu;
use Hryvinskyi\MegaMenu\Model\Click\WrittenSnapshotsInterface;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Version\VersionLookupInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduleFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreClocksFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickSettingsInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuLookupInterface;
use PHPUnit\Framework\TestCase;

class ClickRecorderTest extends TestCase
{
    public function testOnlyAnEnabledCurrentExactPairReachesTheCounterAtStoreMidnight(): void
    {
        $menu = $this->createStub(MenuSwitchInterface::class);
        $menu->method('isEnabled')->willReturn(false, true, true, true, true, true, true, true, true);
        $settings = $this->createStub(ClickSettingsInterface::class);
        $settings->method('enabled')->willReturn(false, true, true, true, true, true, true, true);
        $f = new WrittenFactoryFake();
        $link = $f->link('/same');
        $written = $f->menu(
            $f->head(7, 1, 'sample', 'abc', '', '', [], false, true, [], [], 'open', 'page'),
            'Sample',
            WriteFixture::design([]),
            [
                $f->entry('one', 'one', 'One', null, $f->dropdown([$f->entry('a', 'a', 'A', $link)])),
                $f->entry('two', 'two', 'Two', $link),
            ]
        );
        $lookup = $this->createStub(WrittenMenuLookupInterface::class);
        $lookup->method('writtenMenuOf')->willReturnMap([[7, 1, $written], [8, 1, null], [7, 2, $written]]);
        $counts = $this->createMock(ClickTotalsInterface::class);
        $snapshot = [
            'writtenAt' => '2030-01-01 21:00:00',
            'source' => ['regular' => 5, 'effective' => 5, 'revision' => 1],
        ];
        $snapshots = $this->createStub(WrittenSnapshotsInterface::class);
        $snapshots->method('snapshot')->willReturn($snapshot);
        $counts->expects(self::once())->method('increment')
            ->with(7, 1, 'abc', $snapshot, '2030-01-02', 'one', 'a', true)
            ->willReturn(true);
        $versions = $this->createStub(VersionLookupInterface::class);
        $versions->method('listOf')->willReturn([
            ScheduleFixture::regular(5, 1, '2030-01-01 21:00:00'),
            ScheduleFixture::regular(6, 2, '2030-01-01 23:00:00'),
        ]);
        $recorder = new ClickRecorder(
            new LiveMenu(
                $menu,
                $settings,
                $lookup,
                new ClickVersion($versions, new LiveVersionRule()),
                $snapshots,
                new StoreClocksFake(new \DateTimeImmutable('2030-01-02 00:00:00+02:00'))
            ),
            new ClickLinks($this->createStub(ProductGlimpsesInterface::class)),
            $counts
        );
        self::assertFalse($recorder->record(7, 1, 'abc', 'one', 'a', true), 'Menu off');
        self::assertFalse($recorder->record(7, 1, 'abc', 'one', 'a', true), 'Counting off');
        self::assertFalse($recorder->record(8, 1, 'abc', 'one', 'a', true), 'No written menu');
        self::assertFalse($recorder->record(7, 2, 'abc', 'one', 'a', true), 'Different store');
        self::assertFalse($recorder->record(7, 1, 'old', 'one', 'a', true), 'Stale content');
        self::assertFalse($recorder->record(7, 1, 'abc', 'two', 'a', true), 'Wrong parent');
        self::assertFalse($recorder->record(7, 1, 'abc', 'one', 'A', true), 'Case matters');
        self::assertFalse($recorder->record(7, 1, 'abc', 'one', 'one', true), 'No destination');
        self::assertTrue($recorder->record(7, 1, 'abc', 'one', 'a', true));
    }
}
