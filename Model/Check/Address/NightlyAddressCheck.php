<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Check\AddressProbeInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\AddressCheckingInterface;
use Magento\Framework\Lock\LockManagerInterface;

/**
 * The nightly check of the addresses outside the shop that the menus link to
 *
 * A run does nothing while the setting is off, and ends at once when another run holds its lock, so two runs never
 * overlap. Otherwise it forgets the addresses no menu holds any longer, then requests the addresses not asked since
 * the night began that waited longest — those never checked first, in the order the menus hold them, then those
 * checked longest ago — up to its limit of addresses, and starts no address once its time is used. What is left is
 * for the next run of the same night, until every address was asked once. Each answer is kept as soon as it comes,
 * with the instant it was checked.
 */
class NightlyAddressCheck
{
    /**
     * The name of the lock a run holds
     */
    public const LOCK = 'hryvinskyi_mega_menu_check_addresses';

    private const INSTANT = 'Y-m-d H:i:s';

    /**
     * @param AddressCheckingInterface $setting
     * @param LockManagerInterface $locks
     * @param MenuAddressesInterface $addresses
     * @param AddressCheckStoreInterface $checks
     * @param AddressProbeInterface $probe
     * @param StopwatchInterface $stopwatch
     * @param UtcClockInterface $clock
     * @param AddressRun $run
     * @param int $maxAddresses How many addresses a run requests at most
     * @param float $budgetSeconds How long a run may start new requests
     */
    public function __construct(
        private readonly AddressCheckingInterface $setting,
        private readonly LockManagerInterface $locks,
        private readonly MenuAddressesInterface $addresses,
        private readonly AddressCheckStoreInterface $checks,
        private readonly AddressProbeInterface $probe,
        private readonly StopwatchInterface $stopwatch,
        private readonly UtcClockInterface $clock,
        private readonly AddressRun $run,
        private readonly int $maxAddresses = 500,
        private readonly float $budgetSeconds = 600.0
    ) {
    }

    /**
     * Run once, unless the setting is off or another run holds the lock
     *
     * @return void
     */
    public function run(): void
    {
        if (!$this->setting->checksAddresses() || !$this->locks->lock(self::LOCK, 0)) {
            return;
        }
        try {
            $began = $this->run->claim($this->clock->now()->format(self::INSTANT));
            if ($began !== null && $this->ask($began)) {
                $this->run->leave($began);
            }
        } finally {
            $this->locks->unlock(self::LOCK);
        }
    }

    /**
     * Request the addresses not asked since the night began, as many as one run may
     *
     * @param string $began The instant the night began at, in UTC
     * @return bool Whether some are left
     */
    private function ask(string $began): bool
    {
        $started = $this->stopwatch->seconds();
        $urls = $this->addresses->all();
        $this->checks->keepOnly($urls);
        $waiting = $this->waitedLongest($urls, $began);
        foreach (array_slice($waiting, 0, max(0, $this->maxAddresses)) as $url) {
            if ($this->stopwatch->seconds() - $started >= $this->budgetSeconds) {
                return true;
            }
            $answer = $this->probe->probe($url);
            $this->checks->record($url, $answer, $this->clock->now()->format(self::INSTANT));
        }

        return count($waiting) > $this->maxAddresses;
    }

    /**
     * The addresses not asked since the night began, in the order they are requested
     *
     * @param list<string> $urls
     * @param string $began The instant the night began at, in UTC
     * @return list<string>
     */
    private function waitedLongest(array $urls, string $began): array
    {
        $checks = $this->checks->checksOf($urls);
        $order = array_flip($urls);
        $waiting = array_values(array_filter(
            $urls,
            static fn (string $url): bool => !isset($checks[$url]) || $checks[$url]->getCheckedAt() < $began
        ));
        usort($waiting, static fn (string $one, string $other): int => [
            isset($checks[$one]) ? $checks[$one]->getCheckedAt() : '',
            $order[$one],
        ] <=> [
            isset($checks[$other]) ? $checks[$other]->getCheckedAt() : '',
            $order[$other],
        ]);

        return $waiting;
    }
}
