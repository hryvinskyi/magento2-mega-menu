<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

/**
 * What one request answered: its status, and the address a redirect names
 */
class HopAnswer
{
    /**
     * @param int $status The HTTP status; 0 when no answer came
     * @param string $location The Location the answer names; empty when it names none
     */
    public function __construct(private readonly int $status, private readonly string $location)
    {
    }

    /**
     * Get the HTTP status
     *
     * @return int 0 when no answer came
     */
    public function getStatus(): int
    {
        return $this->status;
    }

    /**
     * Get the address the answer names as its Location
     *
     * @return string Empty when it names none
     */
    public function getLocation(): string
    {
        return $this->location;
    }
}
