<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer\Read;

/**
 * Where a link of an export file stands, worded for a person: the titles that lead to it, outermost first, its own
 * title last and in quotes when anything leads to it — `Sale › “Outlet”`, or `About` for an item of the bar
 *
 * What the titles stand under is named before them: the menu when the file holds several, and the campaign that adds
 * or changes the part. A link no title leads to is placed by its campaign, or by its menu.
 */
class LinkPlace
{
    private const JOINT = ' › ';

    /**
     * Get the words of a place
     *
     * @param string $menu The menu's name
     * @param list<string> $under What the titles stand under, outermost first
     * @param list<string> $titles The titles that lead to the link, its own last
     * @return string
     */
    public function of(string $menu, array $under, array $titles): string
    {
        $own = array_pop($titles);
        if ($own === null) {
            return $under === [] ? $menu : implode(self::JOINT, $under);
        }
        $leading = [...$under, ...$titles];

        return $leading === [] ? $own : (string)__('%1 › “%2”', implode(self::JOINT, $leading), $own);
    }
}
