<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Check\Address;

use Hryvinskyi\Clock\Api\StoreClocksInterface;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressAnswer;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressOutcome;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressRun;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressSchedule;
use Hryvinskyi\MegaMenu\Model\Check\Address\NightlyAddressCheck;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\AddressCheckingFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\AddressCheckTableFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\AddressProbeFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\LockManagerFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuAddressesFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StopwatchFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\UtcClockFake;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\FlagManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The nightly run checks the addresses the menus link to that waited longest, as many as it may within its time,
 * never beside another run, and not at all when the shop switched it off; what one run leaves, the next runs of the
 * night check, until every address was asked once
 */
class NightlyAddressCheckTest extends TestCase
{
    private const NOW = '2026-12-10 03:10:00';

    /**
     * @var array<string, mixed> The marks of the shop's night, by code
     */
    private array $marks = [];

    public function testASwitchedOffCheckTakesNoLockAndRequestsNothing(): void
    {
        $locks = new LockManagerFake();
        $probe = new AddressProbeFake();

        $this->night(['https://a.example/'], $probe, $locks, new AddressCheckingFake(false))->run();

        self::assertSame([[], []], [$locks->calls, $probe->probed]);
    }

    public function testARunThatFindsAnotherRunningRequestsNothing(): void
    {
        $probe = new AddressProbeFake();

        $this->night(['https://a.example/'], $probe, new LockManagerFake(false))->run();

        self::assertSame([], $probe->probed);
    }

    public function testTheAddressesNeverCheckedComeFirstThenTheOnesCheckedLongestAgoUpToTheLimit(): void
    {
        $locks = new LockManagerFake();
        $probe = new AddressProbeFake();
        $table = new AddressCheckTableFake([
            'https://recent.example/' => '2026-12-09 03:10:00',
            'https://oldest.example/' => '2026-11-01 03:10:00',
            'https://older.example/' => '2026-12-01 03:10:00',
        ]);
        $addresses = [
            'https://recent.example/',
            'https://never.example/',
            'https://oldest.example/',
            'https://older.example/',
            'https://never-too.example/',
        ];

        $this->night($addresses, $probe, $locks, null, $table, null, 4)->run();

        self::assertSame(
            [
                ['https://never.example/', 'https://never-too.example/', 'https://oldest.example/',
                    'https://older.example/'],
                ['lock ' . NightlyAddressCheck::LOCK . ' 0', 'unlock ' . NightlyAddressCheck::LOCK],
            ],
            [$probe->probed, $locks->calls]
        );
    }

    /**
     * @return array<string, array{float, int}>
     */
    public static function budgets(): array
    {
        return [
            'the last address starts before the time is up' => [4.0, 3],
            'no address starts once the time is up' => [5.0, 2],
        ];
    }

    #[DataProvider('budgets')]
    public function testNoAddressIsRequestedOnceTheRunHasUsedItsTime(float $each, int $probed): void
    {
        $stopwatch = new StopwatchFake();
        $probe = new AddressProbeFake([], $stopwatch, $each);
        $addresses = ['https://a.example/', 'https://b.example/', 'https://c.example/', 'https://d.example/'];

        $this->night($addresses, $probe, null, null, null, $stopwatch, 500, 10.0)->run();

        self::assertCount($probed, $probe->probed);
    }

    public function testTheRunsOfANightAskEveryAddressOnceAndNoneTwice(): void
    {
        $probe = new AddressProbeFake();
        $addresses = [
            'https://a.example/',
            'https://b.example/',
            'https://c.example/',
            'https://d.example/',
            'https://e.example/',
        ];
        $table = new AddressCheckTableFake(array_fill_keys($addresses, '2026-12-09 03:10:00'));
        $check = $this->night($addresses, $probe, null, null, $table, null, 2, 600.0, $this->nightOfARealShop());

        $asked = [];
        foreach (range(1, 4) as $run) {
            $check->run();
            $asked[$run] = count($probe->probed);
        }

        self::assertSame([[1 => 2, 4, 5, 5], $addresses], [$asked, $probe->probed]);
    }

    public function testEachAnswerIsKeptWithTheTimeOfItsCheckAndAnAddressNoMenuHoldsIsForgotten(): void
    {
        $table = new AddressCheckTableFake(['https://gone.example/' => '2026-12-01 03:10:00']);
        $probe = new AddressProbeFake([
            'https://missing.example/' => new AddressAnswer(AddressOutcome::Dead, 404),
            'https://private.example/' => new AddressAnswer(AddressOutcome::Refused, null),
        ]);

        $this->night(['https://missing.example/', 'https://private.example/'], $probe, null, null, $table)->run();

        self::assertSame(
            [
                'https://missing.example/' => [self::NOW, 'dead', 404],
                'https://private.example/' => [self::NOW, 'refused', null],
            ],
            $table->dump()
        );
    }

    /**
     * @param list<string> $addresses
     */
    private function night(
        array $addresses,
        AddressProbeFake $probe,
        ?LockManagerFake $locks = null,
        ?AddressCheckingFake $setting = null,
        ?AddressCheckTableFake $table = null,
        ?StopwatchFake $stopwatch = null,
        int $maxAddresses = 500,
        float $budgetSeconds = 600.0,
        ?AddressRun $run = null
    ): NightlyAddressCheck {
        if ($run === null) {
            $run = $this->createStub(AddressRun::class);
            $run->method('claim')->willReturn(self::NOW);
        }

        return new NightlyAddressCheck(
            $setting ?? new AddressCheckingFake(),
            $locks ?? new LockManagerFake(),
            new MenuAddressesFake($addresses),
            $table ?? new AddressCheckTableFake(),
            $probe,
            $stopwatch ?? new StopwatchFake(),
            new UtcClockFake(self::NOW),
            $run,
            $maxAddresses,
            $budgetSeconds
        );
    }

    /**
     * The night of a shop whose check starts at ten past three, with its marks kept in memory
     *
     * @return AddressRun
     */
    private function nightOfARealShop(): AddressRun
    {
        $flags = $this->createStub(FlagManager::class);
        $flags->method('getFlagData')->willReturnCallback(fn (string $code): mixed => $this->marks[$code] ?? null);
        $flags->method('saveFlag')->willReturnCallback(function (string $code, mixed $value): bool {
            $this->marks[$code] = $value;

            return true;
        });
        $flags->method('deleteFlag')->willReturnCallback(function (string $code): bool {
            unset($this->marks[$code]);

            return true;
        });
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturn('03:10');

        $clocks = $this->createStub(StoreClocksInterface::class);
        $clocks->method('forStore')->willReturn(new UtcClockFake(self::NOW));

        return new AddressRun($clocks, $config, $flags, new AddressSchedule());
    }
}
