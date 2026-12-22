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
use Hryvinskyi\MegaMenu\Model\Click\OpeningRecorder;
use Hryvinskyi\MegaMenu\Model\Click\OpeningTotalsInterface;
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

class OpeningRecorderTest extends TestCase
{
    private const SNAPSHOT = [
        'writtenAt' => '2030-01-01 21:00:00',
        'source' => ['regular' => 5, 'effective' => 5, 'revision' => 1],
    ];

    public function testOneMessageAddsItsWrittenSubmenusTogetherWithinTheCapOfEach(): void
    {
        $totals = $this->createMock(OpeningTotalsInterface::class);
        $totals->expects(self::once())->method('add')
            ->with(7, 1, 'abc', self::SNAPSHOT, '2030-01-02', [
                ['top' => 'women', 'opens' => 20, 'followed' => 20],
                ['top' => '123', 'opens' => 2, 'followed' => 0],
                ['top' => 'sale', 'opens' => 0, 'followed' => 1],
            ], true)
            ->willReturn(true);

        self::assertTrue($this->recorder($totals)->record(7, 1, 'abc', [
            'gone' => ['opens' => 3, 'followed' => 1],
            'women' => ['opens' => 21, 'followed' => 500],
            'plain' => ['opens' => 1, 'followed' => 1],
            'child' => ['opens' => 1, 'followed' => 1],
            123 => ['opens' => 2, 'followed' => -4],
            'sale' => ['opens' => 0, 'followed' => 1],
            'men' => ['opens' => 0, 'followed' => 0],
        ], true));
    }

    public function testAMessageThatNamesNoWrittenSubmenuOrAnOlderMenuAddsNothing(): void
    {
        $totals = $this->createMock(OpeningTotalsInterface::class);
        $totals->expects(self::never())->method('add');
        $recorder = $this->recorder($totals);

        self::assertFalse($recorder->record(7, 1, 'abc', ['gone' => ['opens' => 1, 'followed' => 0]], false));
        self::assertFalse($recorder->record(7, 1, 'old', ['women' => ['opens' => 1, 'followed' => 0]], false));
    }

    private function recorder(OpeningTotalsInterface $totals): OpeningRecorder
    {
        $f = new WrittenFactoryFake();
        $link = $f->link('/same');
        $submenu = $f->dropdown([$f->entry('child', 'child', 'Child', $link, $f->dropdown([]))]);
        $written = $f->menu(
            $f->head(7, 1, 'sample', 'abc', '', '', [], false, true, [], [], 'open', 'page'),
            'Sample',
            WriteFixture::design([]),
            [
                $f->entry('women', 'women', 'Women', $link, $submenu),
                $f->entry('123', '123', 'Men', null, $submenu),
                $f->entry('plain', 'plain', 'Plain', $link),
                $f->entry('sale', 'sale', 'Sale', $link, $submenu),
                $f->entry('men', 'men', 'Men', $link, $submenu),
            ]
        );
        $lookup = $this->createStub(WrittenMenuLookupInterface::class);
        $lookup->method('writtenMenuOf')->willReturn($written);
        $settings = $this->createStub(ClickSettingsInterface::class);
        $settings->method('enabled')->willReturn(true);
        $snapshots = $this->createStub(WrittenSnapshotsInterface::class);
        $snapshots->method('snapshot')->willReturn(self::SNAPSHOT);
        $versions = $this->createStub(VersionLookupInterface::class);
        $versions->method('listOf')->willReturn([ScheduleFixture::regular(5, 1, '2030-01-01 21:00:00')]);

        return new OpeningRecorder(
            new LiveMenu(
                new MegaMenuConfigFake(),
                $settings,
                $lookup,
                new ClickVersion($versions, new LiveVersionRule()),
                $snapshots,
                new StoreClocksFake(new \DateTimeImmutable('2030-01-02 00:00:00+02:00'))
            ),
            $totals
        );
    }
}
