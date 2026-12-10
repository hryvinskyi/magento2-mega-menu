<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Version;

use Hryvinskyi\MegaMenu\Model\Menu\HeaderHandover;
use Hryvinskyi\MegaMenu\Model\Version\PublishingOutlook;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Publishing a menu for the header gives it the header of every store view it serves, whether or not it has ever
 * been published; publishing a menu placed by hand gives it no header at all
 *
 * This is the answer a screen shows before it publishes, so it must say what publishing would do rather than what
 * the menu holds now: a menu never published holds no header and takes them all.
 */
class PublishingOutlookTest extends TestCase
{
    private const MENU = 7;

    /**
     * @return array<string, array{string, list<int>, list<int>}>
     */
    public static function placings(): array
    {
        return [
            'a menu for the header, never published, takes the header of every store view it serves' => [
                MenuInterface::PLACE_HEADER,
                [2, 1],
                [2, 1],
            ],
            'a menu placed by hand takes no header' => [MenuInterface::PLACE_MANUAL, [1, 2], []],
        ];
    }

    /**
     * @param list<int> $served
     * @param list<int> $taken
     */
    #[DataProvider('placings')]
    public function testTheHeadersPublishingWouldGiveAMenuFollowItsPlaceAndTheStoreViewsItServes(
        string $place,
        array $served,
        array $taken
    ): void {
        $menu = $this->createStub(MenuInterface::class);
        $menu->method('getPlace')->willReturn($place);
        $menu->method('getStoreIds')->willReturn($served);
        $menus = $this->createStub(MenuRepositoryInterface::class);
        $menus->method('get')->willReturn($menu);

        $outlook = new PublishingOutlook($menus, new HeaderHandover());

        self::assertSame($taken, $outlook->headersTakenBy(self::MENU));
    }
}
