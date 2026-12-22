<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\AddressCheckingInterface;

/**
 * What is wrong with each path of the shop in the store views it is checked for
 *
 * A path the lookups call missing fails now, with "not found", whether the nightly check is on or not. A path only a
 * visit can judge is what the night found at it; one the night has not visited, or may not visit because the shop's
 * own address leads into a private network, is not checked yet.
 *
 * @phpstan-type Facts array<string, string|int|null>
 * @phpstan-type Fault array{failed: bool, facts: Facts, stores: list<int>}
 */
class ShopPathAnswers
{
    private const INSTANT = 'Y-m-d H:i:s';
    private const NOT_FOUND = 404;
    private const UNCHECKED = 'unchecked';
    private const OFF = 'off';

    /**
     * @param ShopPathsInterface $paths
     * @param AddressCheckReaderInterface $checks
     * @param AddressCheckingInterface $checking
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly ShopPathsInterface $paths,
        private readonly AddressCheckReaderInterface $checks,
        private readonly AddressCheckingInterface $checking,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * Get the faults of each path
     *
     * @param list<string> $paths As typed
     * @param list<int> $storeIds
     * @return array<string, list<Fault>> By the path; a path without a fault in any store view is left out. Store
     *     views with the same fault share one entry
     */
    public function faults(array $paths, array $storeIds): array
    {
        $missing = [
            'outcome' => AddressOutcome::Dead->value,
            'status' => self::NOT_FOUND,
            'checkedAt' => $this->clock->now()->format(self::INSTANT),
        ];
        $found = [];
        $visited = [];
        foreach ($paths === [] ? [] : $storeIds as $storeId) {
            foreach ($this->paths->verdicts($storeId, $paths) as $path => $verdict) {
                if ($verdict === PathVerdict::Missing) {
                    $found[$path] = $this->with($found[$path] ?? [], true, $missing, $storeId);
                }
                if ($verdict === PathVerdict::Undecided) {
                    $visited[] = [$path, $storeId, $this->paths->addressOf($storeId, $path)];
                }
            }
        }
        $checks = $visited !== [] && $this->checking->checksAddresses()
            ? $this->checks->checksOf(array_values(array_unique(array_column($visited, 2))))
            : null;
        foreach ($visited as [$path, $storeId, $address]) {
            $check = $checks[$address] ?? null;
            if ($check?->getOutcome() === AddressOutcome::Ok) {
                continue;
            }
            $facts = $check === null || $check->getOutcome() === AddressOutcome::Refused
                ? ['outcome' => $checks === null ? self::OFF : self::UNCHECKED]
                : [
                    'outcome' => $check->getOutcome()->value,
                    'status' => $check->getStatusCode(),
                    'checkedAt' => $check->getCheckedAt(),
                ];
            $found[$path] = $this->with($found[$path] ?? [], isset($facts['checkedAt']), $facts, $storeId);
        }

        return $found;
    }

    /**
     * The faults of a path with one more store view: added to the fault it shares, or a fault of its own
     *
     * Two visits of one night differ in the instant only; the first one's is told.
     *
     * @param list<Fault> $faults
     * @param bool $failed
     * @param Facts $facts
     * @param int $storeId
     * @return list<Fault>
     */
    private function with(array $faults, bool $failed, array $facts, int $storeId): array
    {
        foreach ($faults as $index => $fault) {
            if ($fault['facts']['outcome'] === $facts['outcome']
                && ($fault['facts']['status'] ?? null) === ($facts['status'] ?? null)
            ) {
                $faults[$index]['stores'][] = $storeId;

                return $faults;
            }
        }
        $faults[] = ['failed' => $failed, 'facts' => $facts, 'stores' => [$storeId]];

        return $faults;
    }
}
