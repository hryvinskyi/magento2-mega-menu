<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Write\MenuWritingInterface;

/**
 * Records each write asked for; a write runs what the test gives it and answers every store view as changed
 */
class MenuWritingFake implements MenuWritingInterface
{
    /**
     * @var list<array{menuId: int, storeIds: list<int>, reason: string, purgedAlready: list<string>}>
     */
    public array $writes = [];

    /**
     * @var list<int> the store views written without a failure, in order
     */
    public array $written = [];

    /**
     * @var list<string> the reason of each write of every menu, in order
     */
    public array $everyReasons = [];

    /**
     * @param (\Closure(int, int): void)|null $write What one write of a menu and store view does
     * @param (\Closure(callable(int, int|null, \Throwable): void|null): void)|null $every What one write of every
     *        menu does; it is given the callback that is told of a failure, or null when there is none
     */
    public function __construct(private readonly ?\Closure $write = null, private readonly ?\Closure $every = null)
    {
    }

    public function writeFor(
        int $menuId,
        array $storeIds,
        string $reason,
        array $purgedAlready = [],
        ?callable $onFailure = null
    ): array {
        $this->writes[] = [
            'menuId' => $menuId,
            'storeIds' => $storeIds,
            'reason' => $reason,
            'purgedAlready' => $purgedAlready,
        ];
        $written = [];
        foreach ($storeIds as $storeId) {
            try {
                if ($this->write !== null) {
                    ($this->write)($menuId, $storeId);
                }
            } catch (\Throwable $failure) {
                if ($onFailure === null) {
                    throw $failure;
                }
                $onFailure($storeId, $failure);
                continue;
            }
            $written[] = $storeId;
        }
        $this->written = [...$this->written, ...$written];

        return $written;
    }

    public function writeEvery(string $reason, ?callable $onFailure = null): int
    {
        $this->everyReasons[] = $reason;
        if ($this->every !== null) {
            ($this->every)($onFailure);
        }

        return 0;
    }
}
