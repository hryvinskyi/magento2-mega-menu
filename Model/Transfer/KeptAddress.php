<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer;

use Hryvinskyi\MegaMenu\Model\Reference\Kind\AddressLinkKind;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceCheckersInterface;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceFields;
use Hryvinskyi\MegaMenu\Model\Tree\ValuesReader;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Reference\PortableReferenceInterface;

/**
 * The address an import may keep in place of a link to a thing the shop does not have
 *
 * Only a path of this shop is kept: it starts with one "/" (two slashes, or a slash and a backslash, leave the host
 * to the browser) and the address kind's own check accepts it. An export writes nothing else in that member, so
 * anything else came from a forged file, and the link can only be left out.
 */
class KeptAddress
{
    private const PATH_OF_THE_SHOP = '~^/(?![/\\\\])~';
    private const ADDRESS = 'u';

    /**
     * @param ReferenceCheckersInterface $kinds
     * @param ValuesReader $reader
     */
    public function __construct(
        private readonly ReferenceCheckersInterface $kinds,
        private readonly ValuesReader $reader
    ) {
    }

    /**
     * Get the address a missing link offers to keep
     *
     * @param PortableReferenceInterface $kind The kind of the reference
     * @param array<string,string|int> $portable The reference as the file writes it
     * @return string '' when no address can be kept
     */
    public function of(PortableReferenceInterface $kind, array $portable): string
    {
        $address = $kind->addressOf($portable);
        if (preg_match(self::PATH_OF_THE_SHOP, $address) !== 1) {
            return '';
        }
        try {
            $this->kinds->checkerOf(AddressLinkKind::CODE)->check(
                $this->reader->read([ReferenceFields::KIND => AddressLinkKind::CODE, self::ADDRESS => $address], ''),
                ''
            );
        } catch (InvalidTreeException) {
            return '';
        }

        return $address;
    }
}
