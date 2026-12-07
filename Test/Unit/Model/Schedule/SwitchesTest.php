<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Schedule;

use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Schedule\Switches;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduleFixture as S;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\SwitchFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The next switch of a menu is the earliest instant after the one asked at which what is live changes: a campaign
 * taking over or handing back, or a regular version going live; a start or an end that changes nothing live is no
 * switch
 */
class SwitchesTest extends TestCase
{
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
            S::regular(1, 1, '2026-11-01 00:00:00'),
            S::campaign(self::A, '2026-11-27 00:00:00', '2026-12-05 00:00:00'),
            S::campaign(self::B, '2026-11-30 00:00:00', '2026-12-02 00:00:00'),
        ];
    }

    /**
     * @return array<string, array{list<VersionInterface>, string, array{string, int, bool}|null}>
     */
    public static function instants(): array
    {
        return [
            'before A: A takes over' => [
                self::regularWithTwoCampaigns(),
                '2026-11-26 12:00:00',
                ['2026-11-27 00:00:00', self::A, true],
            ],
            'the instant A starts is not after itself: B takes over next' => [
                self::regularWithTwoCampaigns(),
                '2026-11-27 00:00:00',
                ['2026-11-30 00:00:00', self::B, true],
            ],
            'inside A before B: B takes over' => [
                self::regularWithTwoCampaigns(),
                '2026-11-28 12:00:00',
                ['2026-11-30 00:00:00', self::B, true],
            ],
            'inside B: B hands back' => [
                self::regularWithTwoCampaigns(),
                '2026-12-01 12:00:00',
                ['2026-12-02 00:00:00', self::B, false],
            ],
            'after both: nothing changes any more' => [self::regularWithTwoCampaigns(), '2026-12-06 12:00:00', null],
            'a campaign ending under one that started later changes nothing' => [
                [
                    S::regular(1, 1, '2026-11-01 00:00:00'),
                    S::campaign(4, '2026-11-29 00:00:00', '2026-12-01 00:00:00'),
                    S::campaign(self::B, '2026-11-30 00:00:00', '2026-12-02 00:00:00'),
                ],
                '2026-11-30 12:00:00',
                ['2026-12-02 00:00:00', self::B, false],
            ],
            'campaigns of a menu with no regular version change nothing' => [
                [S::campaign(self::A, '2026-11-27 00:00:00', '2026-12-05 00:00:00')],
                '2026-11-26 12:00:00',
                null,
            ],
            'a regular version going live under a running campaign' => [
                [
                    S::regular(1, 1, '2026-11-01 00:00:00'),
                    S::regular(5, 2, '2026-12-01 00:00:00'),
                    S::campaign(self::A, '2026-11-27 00:00:00', '2026-12-05 00:00:00'),
                ],
                '2026-11-28 12:00:00',
                ['2026-12-01 00:00:00', 5, true],
            ],
        ];
    }

    /**
     * @param list<VersionInterface> $versions
     * @param string $instant
     * @param array{string, int, bool}|null $next The instant, the version and whether it takes over
     */
    #[DataProvider('instants')]
    public function testTheNextSwitchAfterAnInstant(array $versions, string $instant, ?array $next): void
    {
        $switches = (new Switches(new LiveVersionRule(), new SwitchFactoryFake()))->after($versions, $instant);

        self::assertSame(
            $next,
            isset($switches[0])
                ? [$switches[0]->getAt(), $switches[0]->getVersion()->getId(), $switches[0]->isStart()]
                : null
        );
    }
}
