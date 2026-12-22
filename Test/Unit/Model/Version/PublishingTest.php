<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Version;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\StaleDraftException;
use Hryvinskyi\MegaMenuApi\Api\PublishingOutlookInterface;
use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuStampInterface;
use Hryvinskyi\MegaMenu\Model\Menu\Placing;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Version\ClosedRequests;
use Hryvinskyi\MegaMenu\Model\Version\DraftDifference;
use Hryvinskyi\MegaMenu\Model\Version\DraftToPublish;
use Hryvinskyi\MegaMenu\Model\Version\KeptVersions;
use Hryvinskyi\MegaMenu\Model\Version\Publishing;
use Hryvinskyi\MegaMenu\Model\Version\ScheduledStoreInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuStoreFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduleFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TransactionFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\UtcClockFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\VersionStoreFake;
use PHPUnit\Framework\TestCase;

class PublishingTest extends TestCase
{
    public function testAnUnreviewedSaveMatchingLiveIsStaleBeforeAnyPendingPublicationIsRemoved(): void
    {
        $at = '2026-01-01 10:00:00';
        $menu = (new MenuFactoryFake())->menu(7, 'main', 'Main', MenuInterface::PLACE_MANUAL, [], $at, 'anna');
        $draft = (new MenuFactoryFake([$menu]))->version(
            12,
            7,
            VersionInterface::KIND_DRAFT,
            null,
            '',
            TreeFixture::menu([]),
            null,
            null,
            null,
            null,
            $at,
            'bob',
            '',
            3
        );
        $versions = new VersionStoreFake([$draft, ScheduleFixture::regular(11, 1, $at)]);
        $drafts = new DraftToPublish(
            new MenuStoreFake([$menu]),
            $versions,
            $versions,
            TreeFixture::parser(),
            new DraftDifference(TreeFixture::diff(), $this->createStub(PublishingOutlookInterface::class)),
            new LiveVersionRule()
        );
        $locks = $this->createStub(MenuLockInterface::class);
        $locks->method('lock')->willReturn(true);
        $scheduled = $this->createMock(ScheduledStoreInterface::class);
        $scheduled->expects(self::never())->method('deletePending');
        $publishing = new Publishing(
            new TransactionFake(),
            $locks,
            $this->createStub(MenuStampInterface::class),
            $versions,
            $drafts,
            $versions,
            $scheduled,
            $this->createStub(Placing::class),
            $this->createStub(KeptVersions::class),
            $this->createStub(LiveChanges::class),
            new UtcClockFake(),
            $this->createStub(ClosedRequests::class)
        );

        $this->expectException(StaleDraftException::class);
        $publishing->publish(7, 'anna', '', 2);
    }
}
