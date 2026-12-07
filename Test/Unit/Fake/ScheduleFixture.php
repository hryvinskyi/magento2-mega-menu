<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * Versions of a menu as the schedule reads them: regular versions with the instant they go live, campaigns with
 * their period
 */
class ScheduleFixture
{
    /**
     * A regular version
     *
     * @param int $id
     * @param int $number
     * @param string $liveFrom
     * @param int $menuId
     * @return VersionInterface
     */
    public static function regular(int $id, int $number, string $liveFrom, int $menuId = 7): VersionInterface
    {
        return (new MenuFactoryFake())->version(
            $id,
            $menuId,
            VersionInterface::KIND_REGULAR,
            $number,
            '',
            TreeFixture::menu([]),
            null,
            $liveFrom,
            null,
            null,
            $liveFrom,
            'admin',
            ''
        );
    }

    /**
     * A campaign
     *
     * @param int $id
     * @param string $startsAt
     * @param string $endsAt
     * @param int $menuId
     * @return VersionInterface
     */
    public static function campaign(int $id, string $startsAt, string $endsAt, int $menuId = 7): VersionInterface
    {
        return (new MenuFactoryFake())->version(
            $id,
            $menuId,
            VersionInterface::KIND_CAMPAIGN,
            null,
            'Campaign ' . $id,
            null,
            '[]',
            null,
            $startsAt,
            $endsAt,
            $startsAt,
            'admin',
            ''
        );
    }

    /**
     * A draft, which the schedule never makes live
     *
     * @param int $id
     * @param int $menuId
     * @return VersionInterface
     */
    public static function draft(int $id, int $menuId = 7): VersionInterface
    {
        return (new MenuFactoryFake())->version(
            $id,
            $menuId,
            VersionInterface::KIND_DRAFT,
            null,
            '',
            TreeFixture::menu([]),
            null,
            null,
            null,
            null,
            '2026-11-01 00:00:00',
            'admin',
            ''
        );
    }
}
