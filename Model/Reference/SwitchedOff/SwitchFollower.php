<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference\SwitchedOff;

/**
 * Tells the save that switches a thing off from every other save of it
 *
 * The moment kept is the one a visitor lost the thing: a later save that leaves it off does not move it.
 */
class SwitchFollower
{
    /**
     * @param SwitchedOffRecordInterface $record
     */
    public function __construct(private readonly SwitchedOffRecordInterface $record)
    {
    }

    /**
     * Follow one save of a thing
     *
     * @param string $kind The code of the kind of reference that links to the thing
     * @param string $reference The identifier such a reference names it by
     * @param list<int> $storeIds The store views the save is about; 0 stands for every one
     * @param bool|null $was Whether it was on before the save; null when nothing said so, as for a new thing
     * @param bool|null $is Whether it is on now; null when these store views follow the value of every one again
     * @return void
     */
    public function saved(string $kind, string $reference, array $storeIds, ?bool $was, ?bool $is): void
    {
        if ($is === false) {
            if ($was === true) {
                $this->record->note($kind, $reference, $storeIds);
            }

            return;
        }
        if ($was !== true) {
            $this->record->forget($kind, $reference, $storeIds);
        }
    }
}
