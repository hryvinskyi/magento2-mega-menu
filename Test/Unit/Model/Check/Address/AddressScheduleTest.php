<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Check\Address;

use Hryvinskyi\MegaMenu\Model\Check\Address\AddressSchedule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AddressScheduleTest extends TestCase
{
    /** @return array<string,array{string,string,?string,bool}> */
    public static function ticks(): array
    {
        return [
            'before start' => ['2026-03-29 00:59', '02:30', null, false],
            'first minute after missing hour' => ['2026-03-29 01:00', '02:30', '2026-03-28', true],
            'first occurrence' => ['2026-10-25 00:30', '02:30', null, true],
            'repeated hour' => ['2026-10-25 01:30', '02:30', '2026-10-25', false],
            'moved later after running' => ['2026-10-25 02:10', '03:10', '2026-10-25', false],
            'next local midnight' => ['2026-10-25 23:00', '00:00', '2026-10-25', true],
            'last minute' => ['2026-10-25 22:59', '23:59', null, true],
            'invalid config' => ['2026-10-25 22:59', '00:60', null, false],
            'clock moved back a day' => ['2026-10-25 03:00', '02:30', '2026-10-26', false],
        ];
    }

    #[DataProvider('ticks')]
    public function testOneStartPerLocalDayAtOrAfterTheChosenMinute(
        string $utc,
        string $time,
        ?string $last,
        bool $due
    ): void {
        $now = (new \DateTimeImmutable($utc . ' UTC'))->setTimezone(new \DateTimeZone('Europe/Warsaw'));
        self::assertSame($due, (new AddressSchedule())->due($now, $time, $last));
    }
}
