<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check;

use Hryvinskyi\MegaMenu\Model\Check\Address\AddressCheck;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressCheckReaderInterface;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressOutcome;
use Hryvinskyi\MegaMenu\Model\Check\Address\ShopPathAnswers;
use Hryvinskyi\MegaMenu\Model\Check\Address\TypedAddresses;
use Hryvinskyi\MegaMenuApi\Api\Check\FindingFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Check\MenuCheckInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\AddressCheckingInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\CheckSubjectInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\FindingInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\FindingTone;

/**
 * Whether each address a person typed into the draft leads somewhere
 *
 * No address is requested here. An absolute http or https address is what the nightly check last found at it: one that
 * failed is an error, with the outcome, the status code and the time of the check; one the night never checked is a
 * warning that it is not checked yet ("unchecked"); one that answered is no finding. With the nightly check switched
 * off, nothing stored is read and every such address is a warning that it is not checked ("off").
 *
 * A path of the shop is looked up in the shop itself (ShopPathAnswers), for each store view checked: one the shop has
 * nothing at is an error at once, and one only a visit can judge is told like an address outside. An address nobody
 * typed to its end is an error ("unfinished"): it leads nowhere yet. A place on the page, a mail or phone address are
 * never checked, and say nothing.
 *
 * @phpstan-import-type Fault from ShopPathAnswers
 */
class LinkedAddresses implements MenuCheckInterface
{
    public const CODE = 'outside_address';

    private const UNCHECKED = 'unchecked';
    private const OFF = 'off';
    private const UNFINISHED = 'unfinished';

    /**
     * @param FindingFactoryInterface $findings
     * @param TypedAddresses $typed
     * @param AddressCheckReaderInterface $checks
     * @param AddressCheckingInterface $checking
     * @param ShopPathAnswers $paths
     * @param StoreSpread $spread
     */
    public function __construct(
        private readonly FindingFactoryInterface $findings,
        private readonly TypedAddresses $typed,
        private readonly AddressCheckReaderInterface $checks,
        private readonly AddressCheckingInterface $checking,
        private readonly ShopPathAnswers $paths,
        private readonly StoreSpread $spread
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function findings(CheckSubjectInterface $subject): array
    {
        $links = $this->addressesIn($subject, $this->typed->in(...));
        $addresses = array_values(array_unique(array_column($links, 1)));
        $inside = array_values(array_filter($addresses, $this->typed->isPath(...)));
        $outside = array_values(array_diff($addresses, $inside));
        $faults = $this->paths->faults($inside, $subject->getStoreIds());
        $on = $this->checking->checksAddresses();
        $checked = $on && $outside !== [] ? $this->checks->checksOf($outside) : [];
        $findings = [];
        foreach ($this->addressesIn($subject, $this->typed->unfinishedIn(...)) as [$partId, $address]) {
            $findings[] = $this->unvisited(FindingTone::Error, $partId, $address, self::UNFINISHED);
        }
        foreach ($links as [$partId, $address]) {
            if ($this->typed->isPath($address)) {
                array_push($findings, ...$this->ofPath($partId, $address, $faults[$address] ?? [], $subject));
                continue;
            }
            $finding = $on
                ? $this->findingOf($partId, $address, $checked)
                : $this->unvisited(FindingTone::Warn, $partId, $address, self::OFF);
            if ($finding !== null) {
                $findings[] = $finding;
            }
        }

        return $findings !== [] ? $findings : [$this->findings->create(self::CODE, FindingTone::Ok)];
    }

    /**
     * Every part linking to an address of one sort, with the address, in the order of the tree
     *
     * @param CheckSubjectInterface $subject
     * @param \Closure(array<array-key,mixed>):list<string> $sort The addresses of that sort in the values of a part
     * @return list<array{string, string}> The part and the address
     */
    private function addressesIn(CheckSubjectInterface $subject, \Closure $sort): array
    {
        $tree = $subject->getContent()->getTree();
        $links = [];
        foreach ($tree->getIds() as $partId) {
            foreach ($sort($tree->find($partId)?->getValues()->toArray() ?? []) as $address) {
                $links[] = [$partId, $address];
            }
        }

        return $links;
    }

    /**
     * The findings of a path of the shop one part links to
     *
     * @param string $partId
     * @param string $path
     * @param list<Fault> $faults
     * @param CheckSubjectInterface $subject
     * @return list<FindingInterface>
     */
    private function ofPath(string $partId, string $path, array $faults, CheckSubjectInterface $subject): array
    {
        $findings = [];
        foreach ($faults as $fault) {
            $tone = $fault['failed'] ? FindingTone::Error : FindingTone::Warn;
            foreach ($this->spread->of($fault['stores'], $subject->getStoreIds()) as $storeId) {
                $findings[] = $this->findings->create(
                    self::CODE,
                    $tone,
                    $partId,
                    $storeId,
                    ['url' => $path] + $fault['facts']
                );
            }
        }

        return $findings;
    }

    /**
     * What the night found for one address a part links to
     *
     * @param string $partId
     * @param string $url
     * @param array<string,AddressCheck> $checked
     * @return FindingInterface|null Null for an address that answered
     */
    private function findingOf(string $partId, string $url, array $checked): ?FindingInterface
    {
        $check = $checked[$url] ?? null;
        if ($check === null) {
            return $this->unvisited(FindingTone::Warn, $partId, $url, self::UNCHECKED);
        }
        if ($check->getOutcome() === AddressOutcome::Ok) {
            return null;
        }

        return $this->findings->create(self::CODE, FindingTone::Error, $partId, null, [
            'url' => $url,
            'outcome' => $check->getOutcome()->value,
            'status' => $check->getStatusCode(),
            'checkedAt' => $check->getCheckedAt(),
        ]);
    }

    /**
     * What is said of an address no visit was made to, for the reason given
     *
     * @param FindingTone $tone
     * @param string $partId
     * @param string $url
     * @param string $reason
     * @return FindingInterface
     */
    private function unvisited(FindingTone $tone, string $partId, string $url, string $reason): FindingInterface
    {
        return $this->findings->create(
            self::CODE,
            $tone,
            $partId,
            null,
            ['url' => $url, 'outcome' => $reason]
        );
    }
}
