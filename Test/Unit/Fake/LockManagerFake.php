<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Magento\Framework\Lock\LockManagerInterface;

/**
 * A lock that is given or refused as a test says, recording what was asked
 */
class LockManagerFake implements LockManagerInterface
{
    /**
     * @var list<string> `lock <name> <timeout>` and `unlock <name>`, in order
     */
    public array $calls = [];

    /**
     * @param bool $given Whether a lock asked for is given
     * @param (\Closure(): void)|null $whileWaiting What happens while the lock is waited for: another request's work
     */
    public function __construct(private readonly bool $given = true, private readonly ?\Closure $whileWaiting = null)
    {
    }

    public function lock(string $name, int $timeout = -1): bool
    {
        $this->calls[] = 'lock ' . $name . ' ' . $timeout;
        if ($this->whileWaiting !== null) {
            ($this->whileWaiting)();
        }

        return $this->given;
    }

    public function unlock(string $name): bool
    {
        $this->calls[] = 'unlock ' . $name;

        return true;
    }

    public function isLocked(string $name): bool
    {
        return false;
    }
}
