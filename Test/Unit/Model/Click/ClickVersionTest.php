<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Click;

use Hryvinskyi\MegaMenu\Model\Click\ClickVersion;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Version\VersionLookupInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduleFixture as S;
use PHPUnit\Framework\TestCase;

class ClickVersionTest extends TestCase
{
    public function testOnlyTheWrittenRegularAndCampaignTogetherCanOwnTheClick(): void
    {
        $before = '2030-01-01 10:00:00';
        $start = '2030-01-01 11:00:00';
        $change = '2030-01-01 12:00:00';
        $end = '2030-01-01 13:00:00';
        $versions = $this->createStub(VersionLookupInterface::class);
        $versions->method('listOf')->willReturn([
            S::regular(1, 1, $before), S::regular(2, 2, $change),
            S::campaign(3, $start, $end), S::draft(4),
        ]);
        $version = new ClickVersion($versions, new LiveVersionRule());
        $first = ['regular' => 1, 'effective' => 1, 'revision' => 1];
        $campaign = ['regular' => 1, 'effective' => 3, 'revision' => 1];
        $second = ['regular' => 2, 'effective' => 2, 'revision' => 1];
        self::assertNull($version->at(7, $before, $start, $first));
        self::assertSame(3, $version->at(7, $start, $start, $campaign));
        self::assertNull($version->at(7, $start, $change, $campaign));
        self::assertNull($version->at(7, $change, $end, ['regular' => 2] + $campaign));
        self::assertSame(2, $version->at(7, $end, $end, $second));
        self::assertNull($version->at(7, $end, $change, $second));
        self::assertNull($version->at(7, '2029-01-01 00:00:00', '2029-01-01 00:00:00', $first));
        self::assertSame([null, null, null], [
            $version->at(7, $change, $change, $campaign),
            $version->at(7, $start, $start, ['effective' => 5] + $campaign),
            $version->at(7, $start, $start, ['revision' => 2] + $campaign),
        ]);
    }
}
