<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Click;

use Hryvinskyi\MegaMenu\Model\Click\ClickRetention;
use PHPUnit\Framework\TestCase;

class ClickRetentionTest extends TestCase
{
    public function testRetentionClampsToTheLastLocalDayOfTheTargetMonthAndZeroNeverExpires(): void
    {
        $today = new \DateTimeImmutable('2026-03-31 00:00:00+12:00');
        $retention = new ClickRetention();
        self::assertSame('2024-02-29', $retention->keepFrom($today, 25));
        self::assertSame('2025-02-28', $retention->keepFrom($today, 13));
        self::assertSame('2025-02-01', $retention->keepFrom($today->modify('first day of this month'), 13));
        self::assertNull($retention->keepFrom($today, 0));
    }
}
