<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

use Hryvinskyi\MegaMenuApi\Api\Click\OpeningRecorderInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;

/**
 * Openings are reported by browsers in bulk, so only what a visitor can do in one page view is believed.
 *
 * @phpstan-import-type Opening from OpeningTotalsInterface
 */
class OpeningRecorder implements OpeningRecorderInterface
{
    private const MOST = 20;

    /**
     * @param LiveMenu $live
     * @param OpeningTotalsInterface $totals
     */
    public function __construct(
        private readonly LiveMenu $live,
        private readonly OpeningTotalsInterface $totals
    ) {
    }

    /**
     * @inheritDoc
     */
    public function record(int $menuId, int $storeId, string $revision, array $openings, bool $phone): bool
    {
        $menu = $this->live->counted($menuId, $storeId, $revision);
        $counted = $menu === null ? [] : $this->ofSubmenus($menu, $openings);
        if ($counted === []) {
            return false;
        }
        $moment = $this->live->moment($menuId, $storeId, $revision);

        return $moment !== null && $this->totals->add(
            $menuId,
            $storeId,
            $revision,
            $moment['written'],
            $moment['day'],
            $counted,
            $phone
        );
    }

    /**
     * Keep the numbers of the bar entries that have a submenu, in the order of the message.
     *
     * @param WrittenMenuInterface $menu
     * @param array<int|string,array{opens:int,followed:int}> $openings
     * @return list<Opening>
     */
    private function ofSubmenus(WrittenMenuInterface $menu, array $openings): array
    {
        $known = [];
        foreach ($menu->getEntries() as $entry) {
            if ($entry->getSubmenu() !== null) {
                $known[$entry->getKey()] = true;
            }
        }
        $counted = [];
        foreach (array_intersect_key($openings, $known) as $key => $numbers) {
            $opens = $this->believed($numbers['opens']);
            $followed = $this->believed($numbers['followed']);
            if ($opens + $followed > 0) {
                $counted[] = ['top' => (string)$key, 'opens' => $opens, 'followed' => $followed];
            }
        }

        return $counted;
    }

    /**
     * Bring a number a browser sent into what one page view can hold.
     *
     * @param int $number
     * @return int
     */
    private function believed(int $number): int
    {
        return max(0, min(self::MOST, $number));
    }
}
