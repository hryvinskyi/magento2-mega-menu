<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Preview;

use Hryvinskyi\MegaMenuApi\Api\Preview\PreviewAddressInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\PreviewAddressProviderInterface;

class PreviewAddressProvider implements PreviewAddressProviderInterface
{
    public function __construct(private readonly ?PreviewAddressInterface $writer = null)
    {
    }

    public function writer(): ?PreviewAddressInterface
    {
        return $this->writer;
    }
}
