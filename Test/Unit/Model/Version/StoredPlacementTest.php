<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Version;

use Hryvinskyi\MegaMenu\Model\Version\StoredPlacement;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuStoreFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\PlacementFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreViewsFake;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use PHPUnit\Framework\TestCase;

/**
 * A draft is placed where its stored placement says, among the store views the shop still has; a draft that stores
 * none is placed where the menu is now
 */
class StoredPlacementTest extends TestCase
{
    private const MENU = 7;

    public function testADraftThatStoresNoPlacementIsPlacedWhereTheMenuIsNow(): void
    {
        $placement = $this->placements()->of(self::MENU, null);

        self::assertSame(
            [MenuInterface::PLACE_MANUAL, [2]],
            [$placement->getPlace(), $placement->getStoreIds()]
        );
    }

    public function testAStoreViewTheShopNoLongerHasDropsOutOfAStoredPlacement(): void
    {
        $placements = $this->placements();
        $stored = $placements->print((new PlacementFactoryFake())->create(MenuInterface::PLACE_HEADER, [1, 3, 2]));

        $placement = $placements->of(self::MENU, $stored);

        self::assertSame(
            [MenuInterface::PLACE_HEADER, [1, 2]],
            [$placement->getPlace(), $placement->getStoreIds()]
        );
    }

    public function testARepeatedStoreInAnExistingDraftIsServedOnce(): void
    {
        $placement = $this->placements()->of(self::MENU, '{"place":"header","stores":[1,1]}');

        self::assertSame([1], $placement->getStoreIds());
    }

    public function testAStoredPlacementThatDoesNotReadIsRefused(): void
    {
        $this->expectException(\UnexpectedValueException::class);

        $this->placements()->of(self::MENU, '{"place":"header","stores":"1"}');
    }

    /**
     * The stored placements of a shop with store views 1 and 2, whose menu 7 is placed by hand in store view 2
     *
     * @return StoredPlacement
     */
    private function placements(): StoredPlacement
    {
        $menu = (new MenuFactoryFake())->menu(
            self::MENU,
            'main-menu',
            'Main menu',
            MenuInterface::PLACE_MANUAL,
            [2],
            '2026-12-01 10:00:00',
            'admin'
        );

        return new StoredPlacement(
            new MenuStoreFake([$menu]),
            new PlacementFactoryFake(),
            new StoreViewsFake('de', 1, 'en_US', [1, 2])
        );
    }
}
