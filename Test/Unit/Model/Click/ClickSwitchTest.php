<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Click;

use Hryvinskyi\MegaMenu\Model\Click\ClickSwitch;
use Hryvinskyi\MegaMenu\Model\Click\DailyTotalsInterface;
use Hryvinskyi\MegaMenu\Model\Config\DecidingRow;
use Hryvinskyi\MegaMenu\Model\Config\SettingRowsInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreClocksFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\UtcClockFake;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickSettingsInterface;
use Magento\Config\Model\Config\Reader\Source\Deployed\SettingChecker;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Api\Data\WebsiteInterface;
use Magento\Store\Api\StoreRepositoryInterface;
use Magento\Store\Api\WebsiteRepositoryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ClickSwitchTest extends TestCase
{
    private const DEFAULT = ['default:0' => '2030-01-01 10:00:00'];
    private const WEBSITE = ['websites:3' => '2030-01-02 10:00:00'];
    private const STORE = ['stores:1' => '2030-01-03 22:30:00'];

    /**
     * @param array<string, string> $rows Scope and id => when its row was written, in UTC
     * @param list<string> $locked Scopes whose value a file fixes
     * @param list<string|null> $counted Last day with something counted, one for each kind of totals
     */
    #[DataProvider('switches')]
    public function testTheDateIsThatOfTheRowThatDecides(
        array $rows,
        array $locked,
        array $counted,
        ?string $since
    ): void {
        self::assertSame($since, $this->since(false, $rows, $locked, $counted));
    }

    /**
     * @return iterable<string, array{array<string, string>, list<string>, list<string|null>, string|null}>
     */
    public static function switches(): iterable
    {
        $all = self::DEFAULT + self::WEBSITE + self::STORE;
        yield 'the store view has a value of its own' => [$all, [], [null, null], '2030-01-03T22:30:00+00:00'];
        yield 'the website decides' => [self::DEFAULT + self::WEBSITE, [], [], '2030-01-02T10:00:00+00:00'];
        yield 'the default decides' => [self::DEFAULT, [], [], '2030-01-01T10:00:00+00:00'];
        yield 'nothing is stored' => [[], [], [], null];
        yield 'the store view is locked' => [$all, ['stores/shop'], [], null];
        yield 'the website on the way is locked' => [self::DEFAULT, ['websites/base'], [], null];
        yield 'the default is locked' => [self::DEFAULT, ['default/'], [], null];
        yield 'a lock behind the deciding row' => [
            self::STORE, ['websites/base'], [], '2030-01-03T22:30:00+00:00',
        ];
        yield 'counted until the local day of the switch' => [
            self::STORE, [], ['2030-01-04', '2030-01-02'], '2030-01-03T22:30:00+00:00',
        ];
        yield 'a click counted on a later day' => [self::STORE, [], ['2030-01-05', null], null];
        yield 'an opening counted on a later day' => [self::STORE, [], [null, '2030-01-05'], null];
    }

    public function testThereIsNoDateWhileClicksAreCounted(): void
    {
        self::assertNull($this->since(true, self::STORE, [], []));
    }

    /**
     * @param array<string, string> $rows
     * @param list<string> $locked
     * @param list<string|null> $counted
     */
    private function since(bool $counting, array $rows, array $locked, array $counted): ?string
    {
        $settings = $this->createStub(ClickSettingsInterface::class);
        $settings->method('enabled')->willReturn($counting);
        $store = $this->createConfiguredStub(StoreInterface::class, ['getCode' => 'shop', 'getWebsiteId' => 3]);
        $website = $this->createConfiguredStub(WebsiteInterface::class, ['getCode' => 'base', 'getId' => 3]);
        $stored = $this->createStub(SettingRowsInterface::class);
        $stored->method('writtenAt')->willReturnCallback(
            static fn (string $path, string $scope, int $id): ?string => $path === 'hryvinskyi_mega_menu/clicks/enabled'
                ? $rows[$scope . ':' . $id] ?? null
                : null
        );
        $checker = $this->createStub(SettingChecker::class);
        $checker->method('isReadOnly')->willReturnCallback(
            static fn (string $path, string $scope, ?string $code = null): bool
                => in_array($scope . '/' . $code, $locked, true)
        );
        $totals = array_map(
            fn (?string $day): DailyTotalsInterface
                => $this->createConfiguredStub(DailyTotalsInterface::class, ['lastDay' => $day]),
            $counted
        );

        return (new ClickSwitch(
            $settings,
            new DecidingRow(
                $this->createConfiguredStub(StoreRepositoryInterface::class, ['getById' => $store]),
                $this->createConfiguredStub(WebsiteRepositoryInterface::class, ['getById' => $website]),
                $checker,
                $stored
            ),
            new UtcClockFake('2030-02-01 00:00:00'),
            new StoreClocksFake(new \DateTimeImmutable('2030-02-01 02:00:00+02:00')),
            $totals
        ))->offSince(1)?->format(DATE_ATOM);
    }
}
