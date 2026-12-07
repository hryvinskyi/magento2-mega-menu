<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Visit\Visit;
use Hryvinskyi\MegaMenu\Model\Visit\VisitFactory;

/**
 * The factory Magento generates for a visit, creating the visit as the container does
 */
class VisitFactoryFake extends VisitFactory
{
    public function __construct()
    {
    }

    /**
     * @param array<string, mixed> $data
     * @return Visit
     */
    public function create(array $data = [])
    {
        return new Visit();
    }
}
