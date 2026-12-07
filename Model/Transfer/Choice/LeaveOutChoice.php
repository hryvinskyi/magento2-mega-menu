<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer\Choice;

use Hryvinskyi\MegaMenuApi\Api\MissingLinkChoice;

/**
 * "Leave the link out": nothing stands in its place
 */
class LeaveOutChoice implements MissingLinkChoiceInterface
{
    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return MissingLinkChoice::LeaveOut->value;
    }

    /**
     * @inheritDoc
     */
    public function replacement(string $address): ?array
    {
        return null;
    }
}
