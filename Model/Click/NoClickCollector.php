<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

use Hryvinskyi\MegaMenuApi\Api\Click\ClickConsentStatusInterface;

/** A shop without a storefront collector has no active consent checks for menu clicks. */
class NoClickCollector implements ClickConsentStatusInterface
{
    /**
     * @inheritDoc
     */
    public function requiresConsent(int $storeId): bool
    {
        return false;
    }
}
