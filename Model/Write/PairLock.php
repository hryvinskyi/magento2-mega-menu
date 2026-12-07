<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenuApi\Api\Exception\MenuBeingWrittenException;
use Magento\Framework\Lock\LockManagerInterface;

/**
 * The named lock of a menu and a store view, `hryvinskyi_mega_menu_write_<menu>_<store view>`
 *
 * A writer waits at most two seconds for its turn: a page request cannot be held longer than that, and every other
 * writer is asked for again — the scheduled pass comes round every minute, and a write that could not be made after
 * a change of what is live leaves the written menus marked, which that pass reads.
 *
 * Work asked for while this process already holds the pair's lock runs under the lock it has: the first request of a
 * missing menu holds the pair while it looks for the written menu again and writes it, and the writer inside that is
 * the same process. Asking the lock backend twice would be answered differently by each kind of backend — one counts
 * the asks, another holds nothing but the name and would refuse the second ask until the first is let go.
 */
class PairLock implements PairLockInterface
{
    private const LOCK = 'hryvinskyi_mega_menu_write_';
    private const WAIT_SECONDS = 2;

    /**
     * The pairs this process is writing, by the name of their lock
     *
     * @var array<string, true>
     */
    private array $held = [];

    /**
     * @param LockManagerInterface $locks
     */
    public function __construct(private readonly LockManagerInterface $locks)
    {
    }

    /**
     * @inheritDoc
     */
    public function whileWriting(int $menuId, int $storeId, callable $work): mixed
    {
        $name = self::LOCK . $menuId . '_' . $storeId;
        if (isset($this->held[$name])) {
            return $work();
        }
        if (!$this->locks->lock($name, self::WAIT_SECONDS)) {
            throw new MenuBeingWrittenException(
                __('Menu %1 is being written for store view %2 by something else.', $menuId, $storeId)
            );
        }
        $this->held[$name] = true;
        try {
            return $work();
        } finally {
            unset($this->held[$name]);
            $this->locks->unlock($name);
        }
    }
}
