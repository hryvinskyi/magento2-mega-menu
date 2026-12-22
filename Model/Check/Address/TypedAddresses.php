<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

use Hryvinskyi\MegaMenu\Model\Reference\Kind\AddressLinkKind;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceFields;
use Hryvinskyi\MegaMenu\Model\Reference\UnfinishedAddress;
use Hryvinskyi\MegaMenu\Model\Transfer\ReferenceWalk;

/**
 * Finds the addresses a person typed that a visit could open, an absolute `http` or `https` address and a path of the
 * shop, and the ones nobody typed to their end
 *
 * An address is an `url` reference wherever it stands in the values of a part or of a change. A place on the page and
 * a mail or phone address are none of them.
 */
class TypedAddresses
{
    private const OUTSIDE = '~^https?://~i';

    /**
     * @param ReferenceWalk $walk
     * @param UnfinishedAddress $unfinished
     */
    public function __construct(
        private readonly ReferenceWalk $walk,
        private readonly UnfinishedAddress $unfinished
    ) {
    }

    /**
     * Get the addresses a visit could open in the values of a part or of a change
     *
     * @param array<array-key,mixed> $values
     * @return list<string> In the order they stand
     */
    public function in(array $values): array
    {
        return array_values(array_filter(
            $this->typedIn($values),
            fn (string $address): bool => !$this->unfinished->is($address)
                && ($this->isPath($address) || preg_match(self::OUTSIDE, $address) === 1)
        ));
    }

    /**
     * Get the addresses nobody typed to their end in the values of a part or of a change
     *
     * @param array<array-key,mixed> $values
     * @return list<string> In the order they stand
     */
    public function unfinishedIn(array $values): array
    {
        return array_values(array_filter($this->typedIn($values), $this->unfinished->is(...)));
    }

    /**
     * Whether an address is a path of the shop
     *
     * @param string $address
     * @return bool
     */
    public function isPath(string $address): bool
    {
        return str_starts_with($address, '/');
    }

    /**
     * Every address in the values of a part or of a change
     *
     * @param array<array-key,mixed> $values
     * @return list<string> In the order they stand
     */
    private function typedIn(array $values): array
    {
        $found = [];
        $this->walk->map($values, '', function (array $reference) use (&$found): array {
            $address = $reference[AddressLinkKind::ADDRESS] ?? null;
            if (($reference[ReferenceFields::KIND] ?? null) === AddressLinkKind::CODE && is_string($address)) {
                $found[] = $address;
            }

            return $reference;
        });

        return $found;
    }
}
