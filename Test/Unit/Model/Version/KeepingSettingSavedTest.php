<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Version;

use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Version\KeepingSettingSaved;
use Hryvinskyi\MegaMenu\Model\Version\KeptVersions;
use Hryvinskyi\MegaMenu\Model\Version\ReplacedVersions;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuStoreFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduleFixture as S;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TransactionFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\UtcClockFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\VersionStoreFake;
use Hryvinskyi\MegaMenuApi\Api\Config\VersionKeepingInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Lowering "Keep Published Versions" removes what every menu holds beyond the new number as soon as it is saved, so
 * the number a screen says is kept is the number that is kept; saving another setting removes nothing
 */
class KeepingSettingSavedTest extends TestCase
{
    /**
     * @return array<string, array{list<string>|null, list<int>}>
     */
    public static function savedPaths(): array
    {
        return [
            'the setting itself changed' => [[VersionKeepingInterface::XML_PATH_KEEP_VERSIONS], [11, 21]],
            'the save did not say what changed' => [null, [11, 21]],
            'another setting changed' => [['hryvinskyi_mega_menu/log/enabled'], []],
        ];
    }

    /**
     * @param list<string>|null $changedPaths
     * @param list<int> $removed
     */
    #[DataProvider('savedPaths')]
    public function testEveryMenuKeepsNoMoreThanTheNumberSaved(?array $changedPaths, array $removed): void
    {
        $versions = new VersionStoreFake([
            S::regular(11, 1, '2026-10-01 00:00:00', 7),
            S::regular(12, 2, '2026-10-02 00:00:00', 7),
            S::regular(13, 3, '2026-10-03 00:00:00', 7),
            S::regular(21, 1, '2026-10-01 00:00:00', 8),
            S::regular(22, 2, '2026-10-02 00:00:00', 8),
            S::regular(23, 3, '2026-10-03 00:00:00', 8),
        ]);
        $keeping = $this->createStub(VersionKeepingInterface::class);
        $keeping->method('getKeptVersions')->willReturn(2);
        $locks = $this->createStub(MenuLockInterface::class);
        $locks->method('lock')->willReturn(true);
        $menus = array_map(
            static fn (int $id): MenuInterface => (new MenuFactoryFake())
                ->menu($id, 'm' . $id, 'Menu', MenuInterface::PLACE_MANUAL, [], '2026-10-01 00:00:00', 'anna'),
            [7, 8]
        );

        (new KeepingSettingSaved(
            new MenuStoreFake($menus),
            new TransactionFake(),
            $locks,
            new KeptVersions($versions, new ReplacedVersions(new LiveVersionRule()), $keeping),
            new UtcClockFake()
        ))->saved(null, null, $changedPaths);

        self::assertSame($removed, $versions->deleted);
    }
}
