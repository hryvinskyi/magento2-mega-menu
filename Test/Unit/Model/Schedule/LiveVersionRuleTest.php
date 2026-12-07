<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Schedule;

use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduleFixture as S;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The live version at an instant is the running campaign that started latest, otherwise the regular version in
 * effect; a campaign runs from its start up to, not including, its end; nothing is live before the first regular
 * version
 */
class LiveVersionRuleTest extends TestCase
{
    private const REGULAR = 1;
    private const A = 2;
    private const B = 3;

    /**
     * A regular menu, campaign A from 27 November to 5 December and campaign B from 30 November to 2 December
     *
     * @return list<VersionInterface>
     */
    private static function regularWithTwoCampaigns(): array
    {
        return [
            S::regular(self::REGULAR, 1, '2026-11-01 00:00:00'),
            S::campaign(self::A, '2026-11-27 00:00:00', '2026-12-05 00:00:00'),
            S::campaign(self::B, '2026-11-30 00:00:00', '2026-12-02 00:00:00'),
            S::draft(9),
        ];
    }

    /**
     * @return array<string, array{list<VersionInterface>, string, int|null}>
     */
    public static function instants(): array
    {
        return [
            '29 November: only A runs' => [self::regularWithTwoCampaigns(), '2026-11-29 12:00:00', self::A],
            '1 December: B started after A' => [self::regularWithTwoCampaigns(), '2026-12-01 12:00:00', self::B],
            '3 December: B has ended, A runs on' => [self::regularWithTwoCampaigns(), '2026-12-03 12:00:00', self::A],
            '6 December: both have ended' => [self::regularWithTwoCampaigns(), '2026-12-06 12:00:00', self::REGULAR],
            'the instant B starts is part of B' => [
                self::regularWithTwoCampaigns(),
                '2026-11-30 00:00:00',
                self::B,
            ],
            'the instant B ends is no longer part of it: the other campaign' => [
                self::regularWithTwoCampaigns(),
                '2026-12-02 00:00:00',
                self::A,
            ],
            'the instant A ends is no longer part of it: the regular menu' => [
                self::regularWithTwoCampaigns(),
                '2026-12-05 00:00:00',
                self::REGULAR,
            ],
            'two campaigns starting together: the later id' => [
                [
                    S::regular(1, 1, '2026-11-01 00:00:00'),
                    S::campaign(5, '2026-11-30 00:00:00', '2026-12-02 00:00:00'),
                    S::campaign(4, '2026-11-30 00:00:00', '2026-12-03 00:00:00'),
                ],
                '2026-12-01 00:00:00',
                5,
            ],
            'a campaign of a menu with no regular version: nothing is live' => [
                [S::campaign(2, '2026-11-27 00:00:00', '2026-12-05 00:00:00'), S::draft(9)],
                '2026-12-01 00:00:00',
                null,
            ],
            'a regular version going live later: the earlier one is still in effect' => [
                [S::regular(1, 1, '2026-11-01 00:00:00'), S::regular(2, 2, '2026-12-10 00:00:00')],
                '2026-12-06 00:00:00',
                1,
            ],
            'the instant a regular version goes live is part of it' => [
                [S::regular(1, 1, '2026-11-01 00:00:00'), S::regular(2, 2, '2026-12-10 00:00:00')],
                '2026-12-10 00:00:00',
                2,
            ],
            'two regular versions live from one instant: the higher number' => [
                [S::regular(3, 4, '2026-11-01 00:00:00'), S::regular(2, 3, '2026-11-01 00:00:00')],
                '2026-12-01 00:00:00',
                3,
            ],
        ];
    }

    /**
     * @param list<VersionInterface> $versions
     * @param string $instant
     * @param int|null $live
     */
    #[DataProvider('instants')]
    public function testTheLiveVersionAtAnInstant(array $versions, string $instant, ?int $live): void
    {
        self::assertSame($live, (new LiveVersionRule())->liveAt($versions, $instant)?->getId());
    }
}
