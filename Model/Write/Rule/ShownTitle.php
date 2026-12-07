<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\Rule;

/**
 * The title a store view shows: the one typed for its code, else the one typed for every store view (`*`), else
 * the name of what is linked to
 *
 * A title typed empty counts as not typed, so the next one in that order is shown.
 */
class ShownTitle
{
    private const DEFAULT = '*';

    /**
     * The title shown in a store view
     *
     * @param array<string,string> $typed store view code, or `*`, → text
     * @param string $storeCode
     * @param string $name the name of what is linked to, in the store view
     * @return string '' when nothing is typed and the thing has no name
     */
    public function of(array $typed, string $storeCode, string $name): string
    {
        foreach ([$storeCode, self::DEFAULT] as $code) {
            $title = trim($typed[$code] ?? '');
            if ($title !== '') {
                return $title;
            }
        }

        return $name;
    }
}
