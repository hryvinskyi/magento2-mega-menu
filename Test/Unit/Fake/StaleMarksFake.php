<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Stale\StaleMarksInterface;

/**
 * The marks kept in memory the way the table keeps them: every marking raises its reason's counter, and a removal
 * takes a reason away only while it still has the counter that was read
 */
class StaleMarksFake implements StaleMarksInterface
{
    /**
     * @var array<string, int> reason → counter, in the order the reasons were first marked
     */
    public array $marks = [];

    /**
     * @var list<string> `mark <reason>`, `read` and `remove`, in order
     */
    public array $calls = [];

    public function mark(string $reason): void
    {
        $this->calls[] = 'mark ' . $reason;
        $this->marks[$reason] = ($this->marks[$reason] ?? 0) + 1;
    }

    public function read(): array
    {
        $this->calls[] = 'read';

        return $this->marks;
    }

    public function remove(array $read): void
    {
        $this->calls[] = 'remove';
        foreach ($read as $reason => $counter) {
            if (($this->marks[$reason] ?? null) === $counter) {
                unset($this->marks[$reason]);
            }
        }
    }
}
