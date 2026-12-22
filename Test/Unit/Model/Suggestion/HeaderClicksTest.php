<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Suggestion\HeaderClicks;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickLinksInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickReportInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuLookupInterface;
use PHPUnit\Framework\TestCase;

class HeaderClicksTest extends TestCase
{
    public function testTheLinksOfTheMenuInTheHeaderAreNamedWithTheirClicksTheMostUsedFirst(): void
    {
        $day = ['day' => '2026-03-30', 'storeId' => 1, 'top' => 'bags', 'phone' => false];
        $clicks = $this->createStub(ClickReportInterface::class);
        $clicks->method('daily')->willReturnMap([[8, [1], '2026-03-01', '2026-03-30', [
            $day + ['link' => 'bags', 'clicks' => 5],
            $day + ['link' => 'totes', 'clicks' => 7],
            ['phone' => true] + $day + ['link' => 'bags', 'clicks' => 4],
            $day + ['link' => 'gone', 'clicks' => 90],
        ]]]);
        $place = ['top' => 'bags', 'barTitle' => 'Bags', 'where' => ''];
        $links = $this->createStub(ClickLinksInterface::class);
        $links->method('of')->willReturn([
            $place + ['link' => 'bags', 'title' => 'Bags'], $place + ['link' => 'totes', 'title' => 'Totes'],
        ]);
        $written = $this->createStub(WrittenMenuLookupInterface::class);
        $written->method('writtenMenuOf')
            ->willReturnMap([[8, 1, $this->createStub(WrittenMenuInterface::class)]]);
        $header = $this->createStub(HeaderPlacementInterface::class);
        $header->method('menuIdOf')->willReturnMap([[1, 8], [2, null]]);
        $header = new HeaderClicks($header, $written, $links, $clicks);
        self::assertSame(
            [['title' => 'Bags', 'clicks' => 9], ['title' => 'Totes', 'clicks' => 7]],
            $header->of(1, '2026-03-01', '2026-03-30')
        );
        self::assertSame([], $header->of(2, '2026-03-01', '2026-03-30'));
    }
}
