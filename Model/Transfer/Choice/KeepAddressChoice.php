<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer\Choice;

use Hryvinskyi\MegaMenu\Model\Reference\Kind\AddressLinkKind;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceFields;
use Hryvinskyi\MegaMenuApi\Api\MissingLinkChoice;

/**
 * "Keep as an address": a reference to the address the missing link offers, or nothing when it offers none
 */
class KeepAddressChoice implements MissingLinkChoiceInterface
{
    private const ADDRESS = 'u';

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return MissingLinkChoice::KeepAddress->value;
    }

    /**
     * @inheritDoc
     */
    public function replacement(string $address): ?array
    {
        return $address === '' ? null : [ReferenceFields::KIND => AddressLinkKind::CODE, self::ADDRESS => $address];
    }
}
