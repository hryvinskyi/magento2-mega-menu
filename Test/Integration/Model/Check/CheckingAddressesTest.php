<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Check;

use Hryvinskyi\MegaMenu\Cron\CheckAddresses;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressCheck;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressCheckStoreInterface;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressOutcome;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressPolicy;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressProbe;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressValueFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Check\Address\HopClientInterface;
use Hryvinskyi\MegaMenu\Model\Check\Address\NightlyAddressCheck;
use Hryvinskyi\MegaMenu\Model\Check\HostResolverInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\ScheduledJobs;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\HopClientFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\HostResolverFake;
use Hryvinskyi\MegaMenuApi\Api\Config\AddressCheckingInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

/**
 * The nightly job, as cron runs it through the application's wiring, keeps what each address of a menu answered in
 * its table, forgets the addresses no menu holds, and requests nothing while the setting is off
 *
 * The name service and the HTTP client are replaced by fakes, so no request leaves the machine. The test application
 * grants every lock, so a run that finds the lock held is proven by the unit test of the run.
 */
#[DbIsolation(true)]
class CheckingAddressesTest extends TestCase
{
    private const URL = 'https://www.example.com/sale';
    private const GONE = 'https://gone.example.com/';
    private const NOW = '2026-12-10 03:10:00';

    /**
     * Built again with the fakes for each test, and dropped after it, so no other test meets them
     */
    private const BUILT_WITH_THE_FAKES = [
        CheckAddresses::class,
        NightlyAddressCheck::class,
        AddressProbe::class,
        AddressPolicy::class,
    ];

    /**
     * @var HopClientFake the HTTP client of the test, answering the menu's address
     */
    private HopClientFake $client;

    protected function setUp(): void
    {
        $objects = self::objects();
        $this->client = new HopClientFake(['HEAD ' . self::URL => [200, '']]);
        $objects->addSharedInstance(
            new HostResolverFake(['www.example.com' => ['93.184.215.14']]),
            HostResolverInterface::class,
            true
        );
        $objects->addSharedInstance($this->client, HopClientInterface::class, true);
        foreach (self::BUILT_WITH_THE_FAKES as $type) {
            $objects->removeSharedInstance($type);
        }
        ScheduledJobs::at(self::NOW);
        Menus::stored('mega-menu-address-check-test', 'Checked menu', [], Menus::parser()->parse((string)json_encode([
            'v' => 1,
            'kids' => [['id' => 'i_sale', 'k' => 'item', 'link' => ['k' => 'url', 'u' => self::URL]]],
        ])));
        Objects::get(AddressCheckStoreInterface::class)->record(
            self::GONE,
            Objects::get(AddressValueFactoryInterface::class)
                ->answer(AddressOutcome::Ok, 200),
            '2026-12-01 03:10:00'
        );
    }

    protected function tearDown(): void
    {
        ScheduledJobs::restoreClock();
        $objects = self::objects();
        foreach ([...self::BUILT_WITH_THE_FAKES, HostResolverInterface::class, HopClientInterface::class] as $type) {
            $objects->removeSharedInstance($type, true);
        }
    }

    #[Config('general/locale/timezone', 'UTC', ScopeInterface::SCOPE_STORE, 'admin')]
    public function testTheNightKeepsWhatTheAddressAnsweredAndForgetsAnAddressNoMenuHolds(): void
    {
        Objects::get(CheckAddresses::class)->execute();

        self::assertSame(
            [self::URL => [self::NOW, 'ok', 200]],
            $this->checks()
        );
    }

    #[Config('general/locale/timezone', 'Europe/Warsaw', ScopeInterface::SCOPE_STORE, 'admin')]
    #[Config('hryvinskyi_mega_menu/catalog/check_external_time', '04:11')]
    public function testTheJobWaitsForLocalTimeAndRunsOnlyOnceAcrossCronInvocations(): void
    {
        Objects::get(CheckAddresses::class)->execute();
        self::assertSame([], $this->client->asked());

        foreach (['03:11', '03:12'] as $time) {
            ScheduledJobs::at('2026-12-10 ' . $time . ':00');
            foreach ([CheckAddresses::class, NightlyAddressCheck::class] as $type) {
                self::objects()->removeSharedInstance($type);
            }
            Objects::get(CheckAddresses::class)->execute();
            self::assertSame(['HEAD ' . self::URL], $this->client->asked());
        }
    }

    #[Config(AddressCheckingInterface::XML_PATH_ADDRESS_CHECK, '0')]
    public function testASwitchedOffNightRequestsNothing(): void
    {
        Objects::get(CheckAddresses::class)->execute();

        self::assertSame(
            [[], [self::GONE => ['2026-12-01 03:10:00', 'ok', 200]]],
            [$this->client->requests, $this->checks()]
        );
    }

    /**
     * What the table holds of the two addresses of the test
     *
     * @return array<string, array{string, string, int|null}>
     */
    private function checks(): array
    {
        return array_map(
            static fn (AddressCheck $check): array => [
                $check->getCheckedAt(),
                $check->getOutcome()->value,
                $check->getStatusCode(),
            ],
            Objects::get(AddressCheckStoreInterface::class)->checksOf([self::URL, self::GONE])
        );
    }

    private static function objects(): ObjectManager
    {
        $objects = Bootstrap::getObjectManager();
        if (!$objects instanceof ObjectManager) {
            throw new \LogicException('The test application has no test object manager.');
        }

        return $objects;
    }
}
