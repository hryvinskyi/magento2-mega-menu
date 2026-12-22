<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Schedule;

use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\ScheduleInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The live tree of a stored menu: the regular tree in effect with the stored changes of the live campaign laid over
 * it
 */
#[DbIsolation(true)]
class ScheduleTest extends TestCase
{
    private const LONG_AGO = '2000-01-01 00:00:00';

    public function testTheLiveTreeIsTheRegularTreeWithTheCampaignsChangesWhileItRunsAndThePlainTreeAfter(): void
    {
        $menu = Menus::stored('main-menu', 'Main menu', [1]);
        Menus::versionStore()->insertRegular(
            $menu->getId(),
            1,
            Menus::parser()->print(Menus::tree(['i_home', 'i_sale'])),
            Menus::design(),
            self::LONG_AGO,
            self::LONG_AGO,
            'admin',
            ''
        );
        Menus::versionStore()->insertCampaign(
            $menu->getId(),
            'Black Friday',
            '[{"op":"move","id":"i_sale","to":0}]',
            '2026-11-27 00:00:00',
            '2026-12-05 00:00:00',
            self::LONG_AGO,
            'admin'
        );
        $schedule = Objects::get(ScheduleInterface::class);

        self::assertSame(
            [['i_sale', 'i_home'], ['i_home', 'i_sale']],
            [
                $schedule->liveTreeAt($menu->getId(), '2026-12-01 00:00:00')?->getIds(),
                $schedule->liveTreeAt($menu->getId(), '2026-12-05 00:00:00')?->getIds(),
            ]
        );
    }
}
