<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Storage;

/**
 * Runs writes of the module's tables all or nothing
 */
interface TransactionInterface
{
    /**
     * Run work in one transaction: committed when it returns, rolled back when it throws
     *
     * When the work returns, the transaction has committed, so whatever happens after the call sees its writes.
     *
     * @template T
     * @param callable():T $work
     * @return T What the work returned
     */
    public function run(callable $work): mixed;
}
