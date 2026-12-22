<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Write;

use Hryvinskyi\MegaMenu\Model\Write\DraftMenu;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduleFixture as S;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\VersionStoreFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use PHPUnit\Framework\TestCase;

/**
 * The menu of a draft, written for the preview, shows what the draft holds: its tree and its own Design, whatever
 * the version that is live holds
 */
class DraftMenuTest extends TestCase
{
    public function testTheDraftIsWrittenWithItsOwnDesignAndNotTheLiveOne(): void
    {
        $versions = new VersionStoreFake([
            S::regular(1, 1, '2026-12-01 00:00:00', F::MENU, '{"hl":"#2f5d50"}'),
            S::draft(2, F::MENU, '{"hl":"#7a4b1f"}'),
        ]);
        $menus = $this->createStub(MenuRepositoryInterface::class);
        $menus->method('get')->willReturnCallback(static fn (): MenuInterface => F::menu());

        $written = (new DraftMenu($menus, $versions, (new F())->builder()))->menuOf(F::MENU, F::STORE);

        self::assertSame('#7a4b1f', $written->getDesign()->getAccent());
    }
}
