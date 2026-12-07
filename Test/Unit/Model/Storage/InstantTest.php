<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Storage;

use Hryvinskyi\MegaMenu\Model\Storage\Instant;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * An instant the engine stores is a moment the calendar and the clock have, written as the tables keep it
 */
class InstantTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function texts(): array
    {
        return [
            'a moment the calendar and the clock have' => ['2026-11-27 09:30:00', true],
            'the last second of a day' => ['2026-11-27 23:59:59', true],
            'the leap day of a leap year' => ['2024-02-29 12:00:00', true],
            'a day of the month the month does not have' => ['2026-02-31 00:00:00', false],
            'the leap day of a year that has none' => ['2026-02-29 00:00:00', false],
            'an hour no clock reaches' => ['2026-11-27 24:00:00', false],
            'a minute no clock reaches' => ['2026-11-27 23:60:00', false],
            'a second no clock reaches' => ['2026-11-27 23:59:60', false],
            'a moment written another way' => ['27.11.2026 09:30', false],
            'a moment with a newline after it' => ["2026-11-27 09:30:00\n", false],
        ];
    }

    #[DataProvider('texts')]
    public function testWhetherATextIsAnInstantTheEngineCanStore(string $text, bool $isInstant): void
    {
        self::assertSame($isInstant, (new Instant())->isInstant($text));
    }
}
