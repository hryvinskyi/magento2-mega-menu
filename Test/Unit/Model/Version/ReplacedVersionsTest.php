<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Version;

use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Version\ReplacedVersions;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduleFixture as S;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * "Keep Published Versions" keeps that many published versions, the one in effect counted among them, and removes the
 * older ones; 0 keeps all; the version in effect and a version still going live later are never removed
 */
class ReplacedVersionsTest extends TestCase
{
    private const NOW = '2026-12-04 10:00:00';

    /**
     * Regular versions 1 to the count given, each live a day after the one before, the last in effect now
     *
     * @param int $count
     * @return list<VersionInterface>
     */
    private static function published(int $count): array
    {
        $versions = [];
        for ($number = 1; $number <= $count; $number++) {
            $versions[] = S::regular(100 + $number, $number, sprintf('2026-10-%02d 00:00:00', $number));
        }

        return $versions;
    }

    /**
     * @return array<string, array{list<VersionInterface>, int, list<int>}>
     */
    public static function settings(): array
    {
        return [
            'thirteen published, keep 10: the live one and nine more stay' => [
                self::published(13),
                10,
                [101, 102, 103],
            ],
            'exactly as many as are kept: none goes' => [self::published(10), 10, []],
            'keep 0 keeps all' => [self::published(13), 0, []],
            'an older placement still waiting for the job survives pruning' => [
                [
                    ...self::published(1),
                    S::regular(102, 2, self::NOW, placement: '{"place":"manual","stores":[1]}', applied: false),
                    S::regular(103, 3, self::NOW),
                    S::regular(104, 4, self::NOW),
                ],
                1,
                [101, 103],
            ],
            'the version in effect and one going live later are never removed' => [
                [...self::published(3), S::regular(104, 4, '2026-12-20 00:00:00')],
                1,
                [101, 102],
            ],
        ];
    }

    /**
     * @param list<VersionInterface> $regulars
     * @param int $keep
     * @param list<int> $removed
     */
    #[DataProvider('settings')]
    public function testTheReplacedVersionsBeyondTheNumberKeptAreRemoved(
        array $regulars,
        int $keep,
        array $removed
    ): void {
        self::assertSame(
            $removed,
            (new ReplacedVersions(new LiveVersionRule()))->toRemove($regulars, self::NOW, $keep)
        );
    }
}
