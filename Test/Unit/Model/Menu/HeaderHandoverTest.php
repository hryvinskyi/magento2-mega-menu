<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Menu;

use Hryvinskyi\MegaMenu\Model\Menu\HeaderHandover;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A live menu for the header holds the header of every store view it serves and of no other; a menu placed by hand
 * or never published holds none
 */
class HeaderHandoverTest extends TestCase
{
    /**
     * @return array<string, array{string, list<int>, bool, list<int>, list<int>, list<int>}>
     */
    public static function placings(): array
    {
        $header = MenuInterface::PLACE_HEADER;

        return [
            'a live header menu takes every store view it serves' => [$header, [1, 2], true, [1], [1, 2], []],
            'a live header menu gives back a store view it no longer serves' => [$header, [1], true, [1, 2], [1], [2]],
            'a live menu placed by hand gives back every header' => [
                MenuInterface::PLACE_MANUAL, [1, 2], true, [1, 2], [], [1, 2],
            ],
            'a header menu never published takes no header' => [$header, [1], false, [], [], []],
        ];
    }

    /**
     * @param list<int> $served
     * @param list<int> $held
     * @param list<int> $taken
     * @param list<int> $givenBack
     */
    #[DataProvider('placings')]
    public function testAMenuHoldsTheHeadersItsPlaceAndItsLifeGiveIt(
        string $place,
        array $served,
        bool $live,
        array $held,
        array $taken,
        array $givenBack
    ): void {
        $handover = new HeaderHandover();
        $takes = $handover->taken($place, $served, $live);

        self::assertSame([$taken, $givenBack], [$takes, $handover->givenBack($held, $takes)]);
    }
}
