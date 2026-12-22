<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Check\Address\MenuAddressesInterface;

/**
 * The addresses outside the shop the menus link to, as a test lists them
 */
class MenuAddressesFake implements MenuAddressesInterface
{
    /**
     * @param list<string> $addresses
     */
    public function __construct(private readonly array $addresses)
    {
    }

    public function all(): array
    {
        return $this->addresses;
    }
}
