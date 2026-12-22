<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Version;

use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\Placing;
use Hryvinskyi\MegaMenu\Model\Version\KeptVersions;
use Hryvinskyi\MegaMenu\Model\Version\PublicationOutboxInterface;
use Hryvinskyi\MegaMenu\Model\Version\ScheduledGoingLive;
use Hryvinskyi\MegaMenu\Model\Version\ScheduledStoreInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduleFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TransactionFake;
use PHPUnit\Framework\TestCase;

/**
 * A version that waits to be applied and says nowhere to place the menu is closed, and places nothing
 */
class ScheduledGoingLiveTest extends TestCase
{
    private const NOW = '2026-12-04 10:00:00';

    public function testADueVersionWithoutAPlacementIsMarkedAsAppliedAndMovesNoHeader(): void
    {
        $due = ScheduleFixture::regular(301, 2, '2026-12-01 10:00:00', applied: false);
        $store = $this->createMock(ScheduledStoreInterface::class);
        $store->method('dueBy')->willReturn([$due]);
        $store->expects(self::once())->method('markApplied')->with(301, self::NOW)->willReturn(true);
        $placing = $this->createMock(Placing::class);
        $placing->expects(self::never())->method('apply');
        $outbox = $this->createMock(PublicationOutboxInterface::class);
        $outbox->expects(self::never())->method('record');
        $goingLive = new ScheduledGoingLive(
            new TransactionFake(),
            $this->createConfiguredStub(MenuLockInterface::class, ['lock' => true]),
            $store,
            $placing,
            $this->createStub(KeptVersions::class),
            $outbox
        );

        self::assertFalse($goingLive->apply($due, self::NOW));
    }
}
