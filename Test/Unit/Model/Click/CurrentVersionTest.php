<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Click;

use Hryvinskyi\MegaMenu\Model\Click\ClickVersion;
use Hryvinskyi\MegaMenu\Model\Click\LiveMenu;
use Hryvinskyi\MegaMenu\Model\Click\WrittenSnapshotsInterface;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Version\VersionLookupInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MegaMenuConfigFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduleFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreClocksFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickSettingsInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuLookupInterface;
use PHPUnit\Framework\TestCase;

class CurrentVersionTest extends TestCase
{
    public function testTheWrittenWinnerCanBeReadWithoutCountingWhenLocalStatisticsAreOff(): void
    {
        $f = new WrittenFactoryFake();
        $head = $f->head(7, 1, 'sample', 'abc', '', '', [], false, false, [], [], 'open', 'page');
        $lookup = $this->createStub(WrittenMenuLookupInterface::class);
        $lookup->method('writtenMenuOf')->willReturn($f->menu($head, 'Shop', WriteFixture::design([]), []));
        $versions = $this->createStub(VersionLookupInterface::class);
        $versions->method('listOf')->willReturn([ScheduleFixture::regular(5, 1, '2030-01-01 10:00:00')]);
        $settings = $this->createStub(ClickSettingsInterface::class);
        $settings->method('enabled')->willReturn(false);
        $snapshots = $this->createStub(WrittenSnapshotsInterface::class);
        $snapshots->method('snapshot')->willReturn([
            'writtenAt' => '2030-01-01 11:00:00',
            'source' => ['regular' => 5, 'effective' => 5, 'revision' => 1],
        ]);
        $reader = new LiveMenu(
            new MegaMenuConfigFake(),
            $settings,
            $lookup,
            new ClickVersion($versions, new LiveVersionRule()),
            $snapshots,
            new StoreClocksFake(new \DateTimeImmutable('2030-01-01 12:00:00Z'))
        );
        self::assertSame(5, $reader->current(7, 1, 'abc'));
        self::assertNull($reader->current(7, 1, 'stale'));
    }
}
