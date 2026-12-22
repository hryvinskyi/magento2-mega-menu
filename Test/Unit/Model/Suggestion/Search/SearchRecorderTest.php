<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion\Search;

use Hryvinskyi\MegaMenu\Model\Catalogue\PageCategoriesInterface;
use Hryvinskyi\MegaMenu\Model\Suggestion\Search\KeptTerm;
use Hryvinskyi\MegaMenu\Model\Suggestion\Search\OriginCategory;
use Hryvinskyi\MegaMenu\Model\Suggestion\Search\SearchRecorder;
use Hryvinskyi\MegaMenu\Model\Suggestion\Settings;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\SearchTermsFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreClocksFake;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use PHPUnit\Framework\TestCase;

class SearchRecorderTest extends TestCase
{
    /** @var SearchTermsFake */
    private SearchTermsFake $terms;
    protected function setUp(): void
    {
        $this->terms = new SearchTermsFake();
    }

    public function testASearchCountsOnTheDayOfTheStoreViewForTheCategoryItBeganOn(): void
    {
        $recorder = $this->recorder();
        self::assertTrue($recorder->record(1, 'Strap', '/bags.html'));
        self::assertTrue($recorder->record(1, 'strap ', '/bags.html'));
        self::assertTrue($recorder->record(1, 'strap', ''));
        self::assertSame(
            ['1/2026-03-30/strap/10' => 2, '1/2026-03-30/strap/0' => 1],
            $this->terms->rows
        );
    }

    public function testNothingIsKeptWhileSuggestionsOrTheMenuAreSwitchedOffOrTheTermIsRefused(): void
    {
        foreach ([$this->recorder(suggestions: false), $this->recorder(menu: false)] as $off) {
            self::assertFalse($off->isOn(1));
            self::assertFalse($off->record(1, 'strap', ''));
        }
        self::assertFalse($this->recorder()->record(1, 'anna@example', ''));
        self::assertSame([], $this->terms->rows);
    }

    public function testAFullDayTakesNoNewTermAndStillCountsTheOnesItHas(): void
    {
        $recorder = $this->recorder();
        $recorder->record(1, 'strap', '');
        $this->terms->others = 4999;
        self::assertTrue($recorder->record(1, 'strap', ''));
        self::assertFalse($recorder->record(1, 'belt', ''));
        $this->terms->others = 4998;
        self::assertTrue($recorder->record(1, 'belt', ''));
        self::assertSame(['1/2026-03-30/strap/0' => 2, '1/2026-03-30/belt/0' => 1], $this->terms->rows);
    }

    private function recorder(bool $suggestions = true, bool $menu = true): SearchRecorder
    {
        $settings = $this->createStub(Settings::class);
        $settings->method('enabled')->willReturn($suggestions);
        $switch = $this->createStub(MenuSwitchInterface::class);
        $switch->method('isEnabled')->willReturn($menu);
        $pages = $this->createStub(PageCategoriesInterface::class);
        $pages->method('pathsOf')->willReturnMap([[1, '/bags.html', [[10]]], [1, '', []]]);

        return new SearchRecorder(
            $settings,
            $switch,
            new KeptTerm(),
            $pages,
            new OriginCategory(),
            $this->terms,
            new StoreClocksFake(new \DateTimeImmutable('2026-03-30T00:01:00+02:00'))
        );
    }
}
