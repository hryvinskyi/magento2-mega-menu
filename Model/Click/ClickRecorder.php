<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

use Hryvinskyi\MegaMenuApi\Api\Click\ClickRecorderInterface;

class ClickRecorder implements ClickRecorderInterface
{
    /**
     * @param LiveMenu $live
     * @param ClickLinks $links
     * @param ClickTotalsInterface $totals
     */
    public function __construct(
        private readonly LiveMenu $live,
        private readonly ClickLinks $links,
        private readonly ClickTotalsInterface $totals
    ) {
    }

    /**
     * @inheritDoc
     */
    public function record(
        int $menuId,
        int $storeId,
        string $revision,
        string $top,
        string $link,
        bool $phone
    ): bool {
        if ($top === '' || $link === '') {
            return false;
        }
        $menu = $this->live->counted($menuId, $storeId, $revision);
        if ($menu === null || !$this->links->contains($menu, $top, $link)) {
            return false;
        }
        $moment = $this->live->moment($menuId, $storeId, $revision);

        return $moment !== null && $this->totals->increment(
            $menuId,
            $storeId,
            $revision,
            $moment['written'],
            $moment['day'],
            $top,
            $link,
            $phone
        );
    }
}
