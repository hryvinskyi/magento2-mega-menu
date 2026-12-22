<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check;

use Hryvinskyi\MegaMenuApi\Api\Check\WrittenMenuCheckInterface;
use Hryvinskyi\MegaMenuApi\Api\Check\WrittenMenuChecksInterface;

/**
 * Runs the pool of checks of a written menu, each over the same menus, and keeps their findings in pool order
 *
 * The pool is the `checks` argument in di.xml. The engine puts no check there itself: what a written menu costs or
 * opens is known where it is printed.
 */
class WrittenMenuChecks implements WrittenMenuChecksInterface
{
    /**
     * @param array<array-key,WrittenMenuCheckInterface> $checks
     */
    public function __construct(private readonly array $checks = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function run(array $menus): array
    {
        $findings = [];
        foreach ($this->checks as $check) {
            array_push($findings, ...$check->findingsIn($menus));
        }

        return $findings;
    }
}
