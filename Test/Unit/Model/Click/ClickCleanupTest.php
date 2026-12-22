<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Click;

use Hryvinskyi\MegaMenu\Model\Click\ClickCleanup;
use Hryvinskyi\MegaMenu\Model\Click\ClickRetention;
use Hryvinskyi\MegaMenu\Model\Click\ClickSettings;
use Hryvinskyi\MegaMenu\Model\Click\DailyTotalsInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreClocksFake;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\TestCase;

class ClickCleanupTest extends TestCase
{
    public function testEveryKindOfTotalsLosesTheDaysBeforeTheSameLocalCutoff(): void
    {
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturn('13');

        (new ClickCleanup(
            ['clicks' => $this->purged('2030-02-15'), 'openings' => $this->purged('2030-02-15')],
            new ClickSettings($config),
            new ClickRetention(),
            new StoreClocksFake(new \DateTimeImmutable('2031-03-15 00:30:00+01:00'))
        ))->execute();
    }

    private function purged(string $day): DailyTotalsInterface
    {
        $totals = $this->createMock(DailyTotalsInterface::class);
        $totals->method('stores')->willReturn([1]);
        $totals->expects(self::once())->method('removeBefore')->with(1, $day);

        return $totals;
    }
}
