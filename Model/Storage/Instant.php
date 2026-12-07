<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Storage;

/**
 * An instant as the engine keeps it: `Y-m-d H:i:s` in UTC, a day the calendar has at a time a clock reaches
 *
 * Written this way, instants compare as texts in the order of time, which is why every instant the engine stores
 * and every instant that arrives from outside is held to this one rule. The platform's adapter runs without strict
 * mode, so a day no month has would be stored as zeros instead of being refused.
 */
class Instant
{
    /**
     * The format the tables keep an instant in
     */
    public const FORMAT = 'Y-m-d H:i:s';

    /**
     * The shape of an instant, anchored so that nothing follows it
     */
    private const SHAPE = '/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2}):(\d{2})$/D';

    /**
     * Whether a text is an instant the engine can keep
     *
     * @param string $text
     * @return bool
     */
    public function isInstant(string $text): bool
    {
        return preg_match(self::SHAPE, $text, $part) === 1
            && checkdate((int)$part[2], (int)$part[3], (int)$part[1])
            && (int)$part[4] < 24 && (int)$part[5] < 60 && (int)$part[6] < 60;
    }
}
