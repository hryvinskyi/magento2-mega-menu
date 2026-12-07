<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Schedule;

use Hryvinskyi\MegaMenu\Model\Menu\MenuDesignReader;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Schedule\Schedule;
use Hryvinskyi\MegaMenu\Model\Schedule\Switches;
use Hryvinskyi\MegaMenu\Model\Version\VersionLookupInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduleFixture as S;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\SwitchFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\SwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use PHPUnit\Framework\TestCase;

/**
 * The upcoming switches of the shop are those of every menu, soonest first, as many as asked for
 */
class UpcomingSwitchesTest extends TestCase
{
    public function testTheSwitchesOfEveryMenuSoonestFirstAsManyAsAskedFor(): void
    {
        $versions = $this->createStub(VersionLookupInterface::class);
        $versions->method('listOf')->willReturnMap([
            [7, [
                S::regular(1, 1, '2026-11-01 00:00:00', 7),
                S::campaign(2, '2026-11-27 00:00:00', '2026-12-05 00:00:00', 7),
            ]],
            [8, [
                S::regular(11, 1, '2026-11-01 00:00:00', 8),
                S::campaign(12, '2026-11-28 00:00:00', '2026-11-29 00:00:00', 8),
            ]],
        ]);
        $menus = $this->createStub(MenuRepositoryInterface::class);
        $menus->method('getList')->willReturn([$this->menu(7), $this->menu(8)]);
        $schedule = new Schedule(
            $versions,
            $menus,
            new LiveVersionRule(),
            new Switches(new LiveVersionRule(), new SwitchFactoryFake()),
            TreeFixture::changes()
        );

        self::assertSame(
            [
                [7, '2026-11-27 00:00:00', true],
                [8, '2026-11-28 00:00:00', true],
                [8, '2026-11-29 00:00:00', false],
            ],
            array_map(
                static fn (SwitchInterface $switch): array => [
                    $switch->getMenuId(),
                    $switch->getAt(),
                    $switch->isStart(),
                ],
                $schedule->upcoming('2026-11-26 00:00:00', 3)
            )
        );
    }

    private function menu(int $id): MenuInterface
    {
        $factory = new MenuFactoryFake();

        return $factory->menu(
            $id,
            'menu-' . $id,
            'Menu ' . $id,
            MenuInterface::PLACE_HEADER,
            [1],
            (new MenuDesignReader($factory))->defaults(),
            '2026-11-01 00:00:00',
            'admin'
        );
    }
}
