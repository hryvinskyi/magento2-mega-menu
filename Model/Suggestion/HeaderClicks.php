<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\MegaMenuApi\Api\Click\ClickLinksInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickReportInterface;
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuLookupInterface;

/** What visitors click in the menu a header shows today, which a new menu for the same header can learn from */
class HeaderClicks
{
    /**
     * @param HeaderPlacementInterface $header
     * @param WrittenMenuLookupInterface $written
     * @param ClickLinksInterface $links
     * @param ClickReportInterface $clicks
     */
    public function __construct(
        private readonly HeaderPlacementInterface $header,
        private readonly WrittenMenuLookupInterface $written,
        private readonly ClickLinksInterface $links,
        private readonly ClickReportInterface $clicks
    ) {
    }

    /**
     * Add up the clicks of each link the menu still has, both days included
     *
     * @param int $storeId
     * @param string $from
     * @param string $to
     * @return list<array{title:string,clicks:int}> The most used first; empty while the header shows no menu of ours
     */
    public function of(int $storeId, string $from, string $to): array
    {
        $menuId = $this->header->menuIdOf($storeId);
        $menu = $menuId === null ? null : $this->written->writtenMenuOf($menuId, $storeId);
        if ($menuId === null || $menu === null) {
            return [];
        }
        $counts = [];
        foreach ($this->clicks->daily($menuId, [$storeId], $from, $to) as $row) {
            $counts[$row['link']] = ($counts[$row['link']] ?? 0) + $row['clicks'];
        }
        $used = [];
        foreach ($this->links->of($menu) as $link) {
            if (isset($counts[$link['link']])) {
                $used[$link['link']] = ['title' => $link['title'], 'clicks' => $counts[$link['link']]];
            }
        }
        usort($used, static fn (array $a, array $b): int => $b['clicks'] <=> $a['clicks']);

        return $used;
    }
}
