<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Version;

use Hryvinskyi\MegaMenu\Model\Version\PublishTime;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\UtcClockFake;
use Hryvinskyi\MegaMenuApi\Api\Exception\PublishRefusedException;
use Hryvinskyi\MegaMenuApi\Api\PublishRefusal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A publish set for a time goes live at an instant after now, kept in UTC whatever zone the time was given in; a time
 * that is not after now is refused with its reason
 */
class PublishTimeTest extends TestCase
{
    private const NOW = '2026-12-04 10:00:00';

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function aheadOfNow(): array
    {
        return [
            'the first second after now' => ['2026-12-04 10:00:01', 'UTC', '2026-12-04 10:00:01'],
            'a time given in a zone ahead of UTC is kept as the UTC instant it names' => [
                '2026-12-04 11:30:00',
                'Europe/Berlin',
                '2026-12-04 10:30:00',
            ],
        ];
    }

    #[DataProvider('aheadOfNow')]
    public function testATimeAfterNowIsKeptAsItsInstantInUtc(string $time, string $zone, string $kept): void
    {
        self::assertSame($kept, $this->time()->ahead(new \DateTimeImmutable($time, new \DateTimeZone($zone))));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function notAheadOfNow(): array
    {
        return [
            'now itself' => ['2026-12-04 10:00:00', 'UTC'],
            'the wall clock of a zone ahead of UTC reads later, but the instant is now' => [
                '2026-12-04 11:00:00',
                'Europe/Berlin',
            ],
        ];
    }

    #[DataProvider('notAheadOfNow')]
    public function testATimeThatIsNotAfterNowIsRefusedBecauseItIsNotAhead(string $time, string $zone): void
    {
        try {
            $this->time()->ahead(new \DateTimeImmutable($time, new \DateTimeZone($zone)));
            self::fail('A time that is not after now was taken.');
        } catch (PublishRefusedException $refusal) {
            self::assertSame(PublishRefusal::TimeNotAhead, $refusal->getReason());
        }
    }

    private function time(): PublishTime
    {
        return new PublishTime(new UtcClockFake(self::NOW));
    }
}
