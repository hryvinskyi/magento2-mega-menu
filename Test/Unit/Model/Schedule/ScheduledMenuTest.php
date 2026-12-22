<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Schedule;

use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Schedule\Schedule;
use Hryvinskyi\MegaMenu\Model\Schedule\ScheduledMenu;
use Hryvinskyi\MegaMenu\Model\Schedule\Switches;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduleFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\SwitchFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\VersionStoreFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use PHPUnit\Framework\TestCase;

class ScheduledMenuTest extends TestCase
{
    public function testTheBarAndItsIdentityFollowTheRegularUnderTheWinningCampaign(): void
    {
        $tree = TreeFixture::menu([[
            'id' => 'bags', 'k' => 'item', 't' => ['*' => 'Bags'], 'link' => ['k' => 'url', 'u' => '/bags'],
        ]]);
        $versions = new VersionStoreFake([
            ScheduleFixture::regular(1, 1, '2026-11-01 00:00:00'),
            ScheduleFixture::regular(2, 2, '2026-11-28 00:00:00', design: '{"hl":"#2f5d50"}', tree: $tree),
            ScheduleFixture::campaign(3, '2026-11-27 00:00:00', '2026-12-05 00:00:00'),
            ScheduleFixture::campaign(
                4,
                '2026-11-30 00:00:00',
                '2026-12-02 00:00:00',
                changes: '[{"op":"set","id":"bags","t":{"*":"Sale"}}]'
            ),
        ]);
        $rule = new LiveVersionRule();
        $schedule = new Schedule(
            $versions,
            $this->createStub(MenuRepositoryInterface::class),
            $rule,
            new Switches($rule, new SwitchFactoryFake()),
            TreeFixture::changes()
        );
        $menus = new ScheduledMenu($schedule, (new WriteFixture())->builder());
        $menu = WriteFixture::menu();
        $during = $menus->at($menu, 1, '2026-11-30 00:00:00');
        self::assertNotNull($during);
        self::assertSame(4, $during['version']->getId());
        self::assertSame(['Sale'], WriteFixture::titles($during['menu']->getEntries()));
        self::assertSame('#2f5d50', $during['menu']->getDesign()->getAccent());
        $after = $menus->at($menu, 1, '2026-12-05 00:00:00');
        self::assertNotNull($after);
        self::assertSame(2, $after['version']->getId());
        self::assertSame(['Bags'], WriteFixture::titles($after['menu']->getEntries()));
        self::assertNull($menus->at($menu, 1, '2026-10-31 23:59:59'));
    }
}
