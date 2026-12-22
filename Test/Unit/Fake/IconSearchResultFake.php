<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\Icons\Api\Data\IconSearchResultInterface;

/**
 * One page of found icons, as a test gives it
 */
class IconSearchResultFake implements IconSearchResultInterface
{
    /**
     * @param list<string> $names
     * @param int $total
     */
    public function __construct(private readonly array $names, private readonly int $total)
    {
    }

    /**
     * @inheritDoc
     */
    public function getNames(): array
    {
        return $this->names;
    }

    /**
     * @inheritDoc
     */
    public function getTotal(): int
    {
        return $this->total;
    }
}
